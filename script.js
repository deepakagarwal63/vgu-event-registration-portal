// Report Chapter 5.1: JavaScript Client-Side Form Validation
function validateRegistrationForm() {
    const name = document.getElementById("participant_name").value.trim();
    const email = document.getElementById("email").value.trim();
    const phone = document.getElementById("phone").value.trim();

    if (name.length < 3 || !/^[a-zA-Z\s.]+$/.test(name)) {
        alert("Please enter a valid full name (letters only, at least 3 characters).");
        return false;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        alert("Please enter a valid email address.");
        return false;
    }

    // Indian Mobile Number Check: Starts with 6, 7, 8, or 9 and has 10 digits
    const phonePattern = /^[6-9][0-9]{9}$/;
    if (!phonePattern.test(phone) || /^(\d)\1{9}$/.test(phone)) {
        alert("Please enter a valid 10-digit Indian mobile number starting with 6, 7, 8, or 9.");
        return false;
    }

    return true;
}
