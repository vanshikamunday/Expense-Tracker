<?php
// session_start();

// if (isset($_SESSION['user_id'])) {
//     header("Location: main.php");
//     exit;
// }

// header("Location: login.php");
// exit;
?>


<?php
session_start();

// Already logged-in users go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: main.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Free Online Expense Tracker - ExpensePro | Budget Manager</title>

    <meta name="description" content="ExpensePro is a free online expense tracker to manage daily income, expenses, monthly budgets and savings. Track your spending and manage money easily.">

    <meta name="robots" content="index, follow">

    <link rel="canonical" href="https://expensepro.infinityfree.io/">

    <meta property="og:title" content="ExpensePro - Free Online Expense Tracker">
    <meta property="og:description" content="Track income, expenses and budgets easily with ExpensePro.">
    <meta property="og:url" content="https://expensepro.infinityfree.io/">
    <meta property="og:type" content="website">

    <link rel="stylesheet" href="assets/css/homepage.css">

    <link rel="icon" href="assets/Premium Purple Expense Tracker Icon.png" type="image/png">

</head>

<body>

<!-- Navbar -->

<nav>
    <a href="index.php" class="logo">
        <img src="assets/Premium%20Purple%20Expense%20Tracker%20Icon.png" alt="ExpensePro Logo">
        ExpensePro
    </a>

    <button class="menu-toggle" id="menuToggle" aria-label="Open navigation menu" aria-expanded="false">
        ☰
    </button>

    <div class="nav-links" id="navLinks">
        <a href="#home">Home</a>
        <a href="#features">Features</a>
        <a href="#about">About</a>
        <a href="feedback.php">Feedback</a>
        <a href="login.php">Login</a>
        <a href="register.php" class="signup-btn">Sign Up</a>
    </div>
</nav>



<!-- Hero Section -->
<section class="hero" id="home">
    <div class="hero-content">

        <h1>
            Free Online Expense Tracker –
            Manage Your Money with <span>ExpensePro</span>
        </h1>

        <p>
            ExpensePro is a smart personal expense tracker that helps
            you track daily expenses, manage income, monitor monthly
            budgets and understand your spending habits.
            Take control of your finances and make smarter financial
            decisions with our easy-to-use budget management tool.
        </p>

        <a href="register.php" class="primary-btn">Get Started</a>
        <a href="#features" class="secondary-btn">Explore Features</a>

    </div>

    <div class="hero-image">
        <img
            src="assets/Premium%20Purple%20Expense%20Tracker%20Icon.png"
            alt="ExpensePro free online expense tracker and budget manager">
    </div>
</section>

<!-- Features Section -->
<section id="features">
    <div class="section-heading">
        <h2>Everything You Need to Manage Money</h2>
        <p>Simple tools to help you stay organized and financially aware.</p>
    </div>

    <div class="features">

        <div class="feature-card">
            <div class="feature-icon">💰</div>
            <h3>Income & Expense Tracking</h3>
            <p>Record your income and expenses and keep track of where your money goes.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📊</div>
            <h3>Reports & Analytics</h3>
            <p>Understand your spending patterns with clear reports and visual charts.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🎯</div>
            <h3>Budget Management</h3>
            <p>Set budgets and monitor your expenses to stay within your limits.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🔍</div>
            <h3>Transaction Filters</h3>
            <p>Find your transactions easily using filters and pagination.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📁</div>
            <h3>CSV Export</h3>
            <p>Export your transaction records for easy access and record keeping.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🌍</div>
            <h3>Currency Settings</h3>
            <p>Manage your financial records with your preferred currency settings.</p>
        </div>

    </div>
</section>

<!-- About Section -->
<section class="about" id="about">
    <div class="about-content">
        <div class="section-heading">
            <h2>About ExpensePro</h2>
        </div>

        <p>
            ExpensePro is a personal expense management platform designed
            to make money management simple and convenient. It helps you
            organize your financial records, monitor budgets and understand
            your spending habits so you can make better financial decisions.
        </p>

        <a href="register.php" class="primary-btn">Start Managing Your Money</a>
    </div>
</section>

<!-- CTA Section -->
<section class="cta">
    <h2>Ready to Manage Your Finances Smarter?</h2>
    <p>Create your ExpensePro account and take the first step towards better money management.</p>
    <a href="register.php">Create Free Account</a>
</section>

<!-- Footer -->

<!-- Premium Footer -->
<footer class="footer">
    <div class="footer-container">

        <div class="footer-brand">
            <div class="footer-logo">
                <img src="assets/Premium%20Purple%20Expense%20Tracker%20Icon.png"
                     alt="ExpensePro Logo">
                <span>ExpensePro</span>
            </div>

            <p>
                Take control of your finances with smart expense tracking.
                Track better, save smarter and manage your money with confidence.
            </p>
        </div>

        <div class="footer-links">
            <h3>Quick Links</h3>
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#about">About Us</a>
        </div>

        <div class="footer-links">
            <h3>Account</h3>
            <a href="login.php">Login</a>
            <a href="register.php">Create Account</a>
        </div>

    </div>

    <div class="footer-bottom">
        <p>© <?php echo date("Y"); ?> ExpensePro. All Rights Reserved.</p>
        <p>Made with 💜 for smarter money management.</p>
    </div>
</footer>

<!-- Signup Popup -->
<div class="popup-overlay" id="signupPopup">
    <div class="popup">
        <button class="close-popup" id="closePopup" aria-label="Close popup">&times;</button>

        <h2>Start Your Financial Journey! 💜</h2>

        <p>
            Ready to take control of your money?
            Join ExpensePro and manage your income, expenses and budgets easily.
        </p>

        <a href="register.php" class="primary-btn">Sign Up Now</a>
    </div>
</div>

<script>
    const popup = document.getElementById("signupPopup");
    const closePopup = document.getElementById("closePopup");

    let popupShown = false;
    let scrollTimer;

    window.addEventListener("scroll", function () {

        if (popupShown || sessionStorage.getItem("signupPopupClosed")) {
            return;
        }

        const scrollableHeight =
            document.documentElement.scrollHeight - window.innerHeight;

        if (scrollableHeight <= 0) {
            return;
        }

        const scrollPercentage =
            (window.scrollY / scrollableHeight) * 100;

        if (scrollPercentage >= 50) {
            clearTimeout(scrollTimer);

            scrollTimer = setTimeout(function () {

                if (!popupShown && !sessionStorage.getItem("signupPopupClosed")) {
                    popup.style.display = "flex";
                    popupShown = true;
                }

            }, 2000);
        } else {
            clearTimeout(scrollTimer);
        }
    });

    closePopup.addEventListener("click", function () {
        popup.style.display = "none";
        sessionStorage.setItem("signupPopupClosed", "true");
    });

    popup.addEventListener("click", function (event) {
        if (event.target === popup) {
            popup.style.display = "none";
            sessionStorage.setItem("signupPopupClosed", "true");
        }
    });
</script>

</body>
</html>

<script>

// Mobile Menu
const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

menuToggle.addEventListener("click", function () {
    navLinks.classList.toggle("active");

    const isOpen = navLinks.classList.contains("active");

    menuToggle.textContent = isOpen ? "✕" : "☰";
    menuToggle.setAttribute("aria-expanded", isOpen);
});

// Close menu after clicking a link
navLinks.querySelectorAll("a").forEach(function (link) {
    link.addEventListener("click", function () {
        navLinks.classList.remove("active");
        menuToggle.textContent = "☰";
        menuToggle.setAttribute("aria-expanded", "false");
    });
});

    </script>