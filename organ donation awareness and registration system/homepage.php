<?php
include 'db.php';

$donor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM donors"))['total'];
$hospital = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM hospitals"))['total'];
$transplant = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM brain_death_cases"))['total'];

$lives = $transplant;
?>

<!DOCTYPE html>
<html>

<head>
    <title>Organ Donation System</title>
    <link rel="stylesheet" href="homepage.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>

<body>

    <!-- HEADER -->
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
        <div class="header-right">
            <i class='bx bxs-user'></i>
            <a href="admin/admin_panel/admin_login.php">
                <button class="btn">Admin Login</button>
            </a>
        </div>


    </header>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="hero-text">
            <h1>Give the <span>Gift</span> of Life</h1>
            <hr width="105%" size="3" color="#fff">
            <p>Become an Organ Donor & Save Lives</p>

            <a href="donor/register.php">
                <button class="btn">Register Now</button>
            </a>

            <a href="awareness.php">
                <button class="btn-outline">Learn More</button>
            </a>
        </div>
    </section>



    <!-- STATS -->
    <section class="stats">
        <div class="stat-box">
            <h2><?php echo $donor; ?>+</h2>
            <p>Registered Donors</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $lives; ?>+</h2>
            <p>Lives Saved</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $hospital; ?>+</h2>
            <p>Hospitals</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $transplant; ?>+</h2>
            <p>Organs Transplanted</p>
        </div>
    </section>


    <!-- PORTALS -->

    <section class="portals">

        <h2>Access Your Portal</h2>

        <p>Login to manage organ donation activities</p><br><br>

        <div class="portal-container">

            <div class="portal-card">
                <i class='bx bx-user'></i>
                <h3>Donor Portal</h3>
                <p>Manage your donor account</p>
                <a href="donor/register.php">Login</a>
            </div>

            <div class="portal-card">
                <i class='bx bx-plus-medical'></i>
                <h3>Hospital Portal</h3>
                <p>Hospitals manage organ requests</p>
                <a href="hospital/login.php">Login</a>
            </div>

            <div class="portal-card">
                <i class='bx bx-shield'></i>
                <h3>Admin Panel</h3>
                <p>Admin manage system</p>
                <a href="admin/admin_panel/admin_login.php">Login</a>
            </div>

        </div>

    </section>

    <!-- WHY DONATE -->
    <section class="why">
        <h2>Why Donate Organs?</h2>
        <div class="why-container">
            <div class="why-card">
                <img src="image/log.jpg">
                <h3>❤️ Save Lives</h3>
                <p>Your organs can save up to 8 lives.</p>
            </div>
            <div class="why-card">
                <img src="image/img.jpg">
                <h3>💚 Healthy Life</h3>
                <p>Spread hope and offer others a healthy life.</p>
            </div>
            <div class="why-card">
                <img src="image/che.jpg">
                <h3>📋 Easy Process</h3>
                <p>Simple registration process to become a donor.</p>
            </div>
            <div class="why-card">
                <img src="image/sec.jpg">
                <h3>🔒 Secure System</h3>
                <p>Your information is safe and confidential.</p>
            </div>
        </div>
    </section>

    <!-- SUCCESS STORIES -->
    <section class="stories">

        <h2> Success Stories </h2>
        <div class="story-container">
            <div class="story-card">
                <img src="image/story2.webp">
                <h3>New Life After Kidney Transplant</h3>
                <p>"Donating was the best decision."
            </div>
            <div class="story-card">
                <img src="image/story1.jpg">
                <h3>Heart Donor Saved My Father</h3>
                <p>"Now I have more time with my dad."</p>
            </div>
            <div class="story-card">
                <img src="image/story3.jpg">
                <h3>Grateful for Life Again</h3>
                <p>"Organ donation gave me a second chance."</p>
            </div>
        </div>

    </section>

    <!-- REGISTER + About -->
    <section class="bottom-section">
        <div class="register">
            <h2>Register as Organ Donor</h2>
            <hr width="90%" size="3" color="white"><br>
            <h4>Sign up today!</h4>
            <p>Make a difference by becoming an organ donor.
                Your decision can give the gift of life to those in need.
                Organ Donation is not just an act of Kindness; It's a Testament to the Remarkable Power of Humanity. To Save Lives and Give Hope where it's needed Most.</p>
            <br>

            <a href="donor/register.php">
                <button class="btn">Register Now</button>
            </a>
        </div>
        <div class="divider">
            <img src="image/op.jpg"><br>
            <h4>WORLD<BR>ORGAN DONATION<BR>DAY</h4><br>
            <p style="text-align:centre;">
                "Gift Your Organs, Save a Life."</p>
            <h4>💚13th Augest💚</h4><br>
        </div>

 
    <div class="awareness-box">

        <h2>Organ Donation Awareness</h2><br><br>

        <p>
            One organ donor can save up to <b>8 lives</b>.
            Organ donation gives patients a second chance at life.
            Be a hero today and register as an organ donor.
        </p><br><br>

        <a href="donor/register.php">
            <button class="btn">Become a Donor</button>
        </a>

    </div>
   </section>
    <footer>
        © 2026 Organ Donation System. All rights reserved.
    </footer>

</body>

</html>