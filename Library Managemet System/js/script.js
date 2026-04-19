document.addEventListener("DOMContentLoaded", function() {
    const loginForm = document.getElementById("loginForm");
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");
    const btnText = document.querySelector(".btn-text");
    const spinner = document.querySelector(".spinner-border");
    
    // Password visibility toggle
    togglePassword.addEventListener("click", function() {
        const type = passwordInput.getAttribute("type");
        passwordInput.setAttribute("type", type === "password" ? "text" : "password");
        
        // Toggle eye icon
        const icon = this.querySelector("i");
        icon.classList.toggle("fa-eye");
        icon.classList.toggle("fa-eye-slash");
    });
    
    // Form submission with loading state
    if (loginForm) {
        loginForm.addEventListener("submit", function(e) {
            const email = this.querySelector('input[type="email"]');
            const password = this.querySelector('input[type="password"]');
            
            if (email.value.trim() && password.value.trim()) {
                // Show loading state
                btnText.classList.add("d-none");
                spinner.classList.remove("d-none");
                return true;
            } else {
                alert("Please fill in all fields");
                e.preventDefault();
                return false;
            }
        });
    }
});