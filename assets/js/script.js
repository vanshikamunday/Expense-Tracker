
document.addEventListener("DOMContentLoaded", function () {

    console.log("Expense Tracker JavaScript Connected!");

    const transactionType = document.getElementById("transaction_type");
    const amountInput = document.getElementById("amount");
    const descriptionInput = document.getElementById("description");
    const charCount = document.getElementById("charCount");

    const submitButton = document.querySelector(
        ".transaction-form button[type='submit']"
    );

    const preview = document.getElementById("transactionPreview");
    const transactionForm = document.querySelector(".transaction-form");


    // Dashboard form functionality
    if (transactionForm && transactionType && amountInput &&
        descriptionInput && charCount && preview && submitButton) {

        // Button text and color
        function updateButton() {

            if (transactionType.value === "income") {

                submitButton.textContent = "Add Income";
                submitButton.style.setProperty(
                    "background-color", "green", "important"
                );

            } else if (transactionType.value === "expense") {

                submitButton.textContent = "Add Expense";
                submitButton.style.setProperty(
                    "background-color", "red", "important"
                );

            } else {

                submitButton.textContent = "Add Transaction";
                submitButton.style.removeProperty("background-color");

            }

        }


        // Live preview
        function updatePreview() {

            const type = transactionType.value;
            const amount = amountInput.value;

            if (type === "" || amount === "" || Number(amount) <= 0) {

                preview.textContent =
                    "Select type and enter amount to see preview.";

                return;
            }

            preview.textContent =
                type.toUpperCase() + " - ₹" + amount;

        }


        // Transaction type change
        transactionType.addEventListener("change", function () {
            updateButton();
            updatePreview();
        });


        // Amount preview
        amountInput.addEventListener("input", updatePreview);


        // Character counter
        descriptionInput.addEventListener("input", function () {

            console.log("Description typed:", descriptionInput.value);

            charCount.textContent =
                descriptionInput.value.length + " / 255 characters";

        });


        // Initial values
        updateButton();
        updatePreview();

        charCount.textContent =
            descriptionInput.value.length + " / 255 characters";


        // Form validation
        transactionForm.addEventListener("submit", function (event) {

            if (transactionType.value === "") {
                event.preventDefault();
                alert("Please select transaction type!");
                return;
            }

            if (amountInput.value === "" || Number(amountInput.value) <= 0) {
                event.preventDefault();
                alert("Please enter a valid amount!");
                return;
            }

            if (descriptionInput.value.trim() === "") {
                event.preventDefault();
                alert("Please enter a description!");
                return;
            }

        });

    }


    // Delete confirmation
    const deleteForms = document.querySelectorAll(".delete-form");

    deleteForms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const confirmDelete = confirm(
                "Are you sure you want to delete this transaction?"
            );

            if (!confirmDelete) {
                event.preventDefault();
            }

        });

    });

});
