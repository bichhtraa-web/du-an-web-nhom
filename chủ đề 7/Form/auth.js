document.querySelectorAll(".toggle-password").forEach(button => {

    button.addEventListener("click", function () {

        const inputId = this.getAttribute("data-target");

        const passwordInput = document.getElementById(inputId);

        if (!passwordInput) {
            return;
        }

        if (passwordInput.type === "password") {

            passwordInput.type = "text";

            this.textContent = "🙈";
            this.setAttribute("aria-label", "Ẩn mật khẩu");
            this.setAttribute("aria-pressed", "true");

        } else {

            passwordInput.type = "password";

            this.textContent = "👁️";
            this.setAttribute("aria-label", "Hiện mật khẩu");
            this.setAttribute("aria-pressed", "false");
        }
    });
});