// script.js
document.addEventListener('DOMContentLoaded', function() {
    // Password toggle for login
    const loginToggle = document.getElementById('togglePassword');
    if (loginToggle) {
        loginToggle.addEventListener('click', function() {
            const type = document.querySelector('input[name="password"]').type === 'password' ? 'text' : 'password';
            document.querySelector('input[name="password"]').type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }

    // Password toggle for registration
    const registerToggle = document.getElementById('toggleConfirmPassword');
    if (registerToggle) {
        registerToggle.addEventListener('click', function() {
            const type = document.querySelector('input[name="confirm_password"]').type === 'password' ? 'text' : 'password';
            document.querySelector('input[name="confirm_password"]').type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }
});