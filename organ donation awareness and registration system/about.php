<?php
include 'db.php';

?>
<!DOCTYPE html>
<html>

<head>
    <title>About Us - Organ Donation System</title>
    <link rel="stylesheet" href="about.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>

<body>

    <!-- NAVBAR -->
    <header>
        <div class="logo">
            <img src="image/logos.png" alt="Logo">
            <span>Organ </span>Donation System
        </div>
        <nav>
            <a href="homepage.php">Home</a>
            <a href="about.php">About</a>
            <a href="awareness.php">Awareness</a>
            <a href="donor/register.php">Register as Donor</a>
            <a href="hospital/login.php">Hospital Login</a>
        </nav>

    </header>

    <!-- HERO SECTION -->
    <section class="about-hero">
        <div class="hero-content">
            <h1>About Us</h1>
            <h2>Making a Difference with Every Donation</h2>
            <p>
                The Organ Donation Awareness & Registration System
                is created to raise awareness of organ donation and provides a secure platform for registration.
            </p>
        </div>
    </section>

    <!-- OUR MISSION -->
    <section class="mission">
        <h2>Our Mission</h2>
        <p>
            To promote organ donation, educate the public about it's<br>
            importance, and provide an easy and secure way for<br> individuals to register as organ doners.
        </p>

        <div class="mission-cards">
            <div class="card">
                <i class='bx bxs-plus-circle'></i>
                <h3>Increase Awareness</h3>
                <p>Educate the public on the benefits of organ donation.</p>
            </div>

            <div class="card">
                <i class='bx bxs-check-shield'></i>
                <h3>Simplify Registration</h3>
                <p>Create an easy-to-use platform for doner registration.</p>
            </div>

            <div class="card">
                <i class='bx bxs-heart'></i>
                <h3>Save Lives</h3>
                <p>Reduce the organ shortage and save lives by increasing the number of registered donors.</p>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="how">
        <h2> How It Works </h2>
        <div class="steps">
            <div class="step">
                <img src="image/lean.jpg">
                <h3>Learn</h3>
                <p>Understand the importance of organ donation.</p>
            </div>
            <div class="step">
                <img src="image/reg.png">
                <h3>Register</h3>
                <p>Sign up using our online form.</p>
            </div>
            <div class="step">
                <img src="image/life.jpg">
                <h3>Save Lives</h3>
                <p>Your donation can save up to 8 lives.</p>
            </div>
        </div>
    </section>

    <!-- TEAM SECTION -->
    <section class="team">
        <h2>Meet Our Team</h2>
        <p>Join us in our mission to save lives through organ donation.</p>
        <a href="donor/register.php" class="btn">Register Now</a>
    </section>

    <footer>
        © 2026 Organ Donation System | Sri Lanka
    </footer>

</body>

</html>