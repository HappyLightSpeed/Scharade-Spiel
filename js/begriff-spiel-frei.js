document.addEventListener('DOMContentLoaded', () => {
  const title = document.querySelector('.title');
  const autorText = document.getElementById('autorText');
  const nextBtn = document.querySelector('.btn-confirm');
  let begriffQueue = [];
  let cooldown = false;
  let keineBegriffeMehr = false;

  const kategorienArray = JSON.parse(localStorage.getItem('selectedKategorien') || '[]');
  const kategorieParam = kategorienArray.length > 0 ? kategorienArray.join(',') : '';
  const SEEN_KEY = `seen_begriffe_v1:${kategorieParam || 'all'}`;

  function loadSeen() {
    try {
      const arr = JSON.parse(localStorage.getItem(SEEN_KEY) || '[]');
      if (!Array.isArray(arr)) return [];
      // keep size bounded
      return arr.filter(n => Number.isInteger(n) && n > 0).slice(-800);
    } catch {
      return [];
    }
  }

  function saveSeen(arr) {
    try {
      localStorage.setItem(SEEN_KEY, JSON.stringify(arr.slice(-800)));
    } catch {
      // ignore quota errors
    }
  }

  function markSeen(id) {
    if (!Number.isInteger(id) || id <= 0) return;
    const seen = loadSeen();
    if (seen.includes(id)) return;
    seen.push(id);
    saveSeen(seen);
  }

  async function ladeBegriffe() {
    if (keineBegriffeMehr) return;

    try {
      const seen = loadSeen();
      const excludeParam = seen.length ? `&exclude=${encodeURIComponent(seen.join(','))}` : '';
      const url = `/api/begriffe/random.php?kategorie=${encodeURIComponent(kategorieParam)}&anzahl=7${excludeParam}`;
      const res = await fetch(url);
      if (!res.ok) throw new Error('Fehler beim Laden der Begriffe');
      const data = await res.json();

      if (data.status !== 'success') throw new Error('Serverfehler beim Laden der Begriffe');

      if (data.begriffe.length === 0) {
        // If we excluded everything already seen, reset and try once more
        if (seen.length > 0) {
          saveSeen([]);
          return ladeBegriffe();
        } else {
          title.textContent = 'Keine Begriffe in den gewählten Kategorien vorhanden.';
          keineBegriffeMehr = true;
          nextBtn.disabled = true;
          return;
        }
      }

      begriffQueue.push(...data.begriffe);

      if (title.textContent.includes('Lade') || title.textContent === '' || title.textContent === 'Begriff') {
        zeigeNaechstenBegriff();
      }

    } catch (err) {
      console.error(err);
      title.textContent = 'Fehler beim Laden des Begriffs';
      keineBegriffeMehr = true;
      nextBtn.disabled = true;
    }
  }

  function zeigeNaechstenBegriff() {
    if (begriffQueue.length === 0) {
      if (!keineBegriffeMehr) {
        title.textContent = 'Lade weitere Begriffe...';
        ladeBegriffe();
      }
      return;
    }

    const begriff = begriffQueue.shift();
    if (begriff && typeof begriff.ID_Begriff === 'number') {
      markSeen(begriff.ID_Begriff);
    }
    title.textContent = begriff.Begriff_Name;
    autorText.textContent = `Autor: ${begriff.username || 'Unbekannt'}`;

    if (begriffQueue.length < 3 && !keineBegriffeMehr) ladeBegriffe();
  }

  nextBtn.addEventListener('click', (e) => {
    e.preventDefault();
    if (cooldown || keineBegriffeMehr) return;

    zeigeNaechstenBegriff();
    cooldown = true;
    nextBtn.disabled = true;
    nextBtn.classList.add('btn-cooldown');

    setTimeout(() => {
      cooldown = false;
      nextBtn.disabled = false;
      nextBtn.classList.remove('btn-cooldown');
    }, 5000);
  });

  ladeBegriffe();
});

