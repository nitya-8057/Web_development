// Simple JavaScript Form Validation

function validateRegisterForm() {
    var name = document.getElementById("name").value.trim();
    var email = document.getElementById("email").value.trim();
    var phone = document.getElementById("phone").value.trim();
    var password = document.getElementById("password").value;

    if (name == "" || email == "" || phone == "" || password == "") {
        alert("Please fill in all the required fields.");
        return false;
    }

    if (password.length < 6) {
        alert("Password must be at least 6 characters long.");
        return false;
    }

    return true;
}

function validateLoginForm() {
    var email = document.getElementById("email").value.trim();
    var password = document.getElementById("password").value;

    if (email == "" || password == "") {
        alert("Please enter both email and password.");
        return false;
    }

    return true;
}

function validateComplaintForm() {
    var category = document.getElementById("category").value;
    var subject = document.getElementById("subject").value.trim();
    var details = document.getElementById("details").value.trim();

    if (category == "" || subject == "" || details == "") {
        alert("Please fill in all complaint details.");
        return false;
    }

    return true;
}

function confirmDelete() {
    return confirm("Are you sure you want to delete this complaint?");
}
