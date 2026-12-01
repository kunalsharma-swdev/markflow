const form = document.getElementById("signup-form");
const usernameInput = document.getElementById("username");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const signupButton = document.getElementById("signup-button");
const statusMessage = document.getElementById("signup-status");

form.addEventListener("submit", async (event) => {
    event.preventDefault();

    signupButton.disabled = true;
    statusMessage.textContent = "Creating account...";

    const credentials = {
        username: usernameInput.value.trim(),
        email: emailInput.value.trim(),
        password: passwordInput.value,
    };

    try {
        const response = await fetch("./api/signup.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            credentials: "same-origin",
            body: JSON.stringify(credentials),
        });

        let result;
        try {
            result = await response.json();
        } catch {
            const text = await response.text();
            throw new Error(text || `Server error (${response.status}).`);
        }

        if (!response.ok || !result.success) {
            throw new Error(result.error || "Signup failed.");
        }

        statusMessage.textContent = result.message;

        window.location.href = "./login.html";
    } catch (error) {
        statusMessage.textContent = error.message;
    } finally {
        signupButton.disabled = false;
    }
});