const API_BASE_URL = "/api/v1";

document.getElementById("loginForm").addEventListener("submit", async (e) => {
    e.preventDefault();

    const email = document.getElementById("email").value;
    const password = document.getElementById("password").value;
    const errorMessage = document.getElementById("errorMessage");

    try {
        const response = await fetch(`${API_BASE_URL}/auth/login`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({ email, password }),
        });

        const data = await response.json();

        if (data.success) {
            localStorage.setItem("authToken", data.data.token);
            localStorage.setItem("userData", JSON.stringify(data.data.user));
            window.location.href = "/dashboard.html";
        } else {
            showError(data.message || "Erro ao realizar login");
        }
    } catch (error) {
        showError("Erro de conexão. Verifique se o servidor está rodando.");
    }
});

function showError(message) {
    const errorMessage = document.getElementById("errorMessage");
    errorMessage.textContent = message;
    errorMessage.style.display = "block";

    setTimeout(() => {
        errorMessage.style.display = "none";
    }, 5000);
}

function checkAuth() {
    const token = localStorage.getItem("authToken");
    if (!token) {
        window.location.href = "/index.html";
    }
}
