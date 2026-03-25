async function checkAuth() {
  try {
    const response = await fetch("../api/auth/protected.php", {
      credentials: "include",
    });

    if (response.status === 401) {
      window.location.href = "../html/login.html";
      return false;
    }
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const result = await response.json();
    if (result.status !== "success") {
      throw new Error("Ungültige API-Antwort");
    }

    // Display user data in the protected content div (protected.html)
    const protectedContent = document.getElementById("protectedContent");
    const username = result.username || "User";
    protectedContent.innerHTML = `
      <h2>Welcome, ${username}!</h2>
      <p>Deine email ist: ${result.email}</p>
      <p>Deine user ID ist: ${result.user_id}</p>
    `;

    return true;
  } catch (error) {
    console.error("Auth check failed:", error);
    window.location.href = "../html/login.html";
    return false;
  }
}

// Check auth when page loads
window.addEventListener("load", checkAuth);