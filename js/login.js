// store the elements
const form = document.getElementById("login-form");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const loginButton = document.getElementById("login-button");
const statusMessage = document.getElementById("login-status");

//listen
form.addEventListener("submit", async (event) => {
    event.preventDefault();

    loginButton.disabled = true;
    statusMessage.textContent = "Logging in...";

    const credentials = {
        email: emailInput.value.trim(),
        password: passwordInput.value,
    };

    try {
        // fetch is used to send a POST request to the login API endpoint with the user's credentials. The response is then processed to determine if the login was successful or if there is an error. If successful, the user is redirected to the index page; otherwise, an error message is displayed.
        const response = await fetch("./api/login.php", {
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
            throw new Error(result.error || "Login failed.");
        }

        statusMessage.textContent = result.message;

        // Redirect after successful authentication
        window.location.href = "./index.php";
    } catch (error) {
        statusMessage.textContent = error.message;
    } finally {
        loginButton.disabled = false;
    }
});