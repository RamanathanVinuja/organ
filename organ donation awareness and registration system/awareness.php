<?php
// awareness.php
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Organ Donation Awareness</title>
    <link rel="stylesheet" href="awareness.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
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
    <section class="hero">
        <div class="hero-text">
            <h1>Organ Donation Awareness</h1>
            <p>Learn about the importance of organ donation and how you can save lives.</p>
            <a href="#why" class="btn">Learn More</a>
        </div>

    </section>

    <!-- WHY SECTION -->

    <section class="why" id="why">
        <h2>Why Organ Donation?</h2>
        <p class="subtitle"> Organ donation is when you decide to gift an organ to save and transform the life of someone else.
            This is a gift like no other, as you have the chance to save someone else.
            You can donate organs while you are alive (living organ donation), however,
            most organ donations come from people who have died.
            As you know people don’t die in circumstances that make it possible for them to donate their organs.
            This is why every potential donor is important.
        </p>

        <h2>How can you Donate an Organ?</h2>
        <p class="subtitle"> It is simple. First gather as much information about being an organ donor.
            The information is freely available online.
            The next step is to make up your own mind if you like to be a donor and then talk to your loved ones about your decision,
            so that that they can support your worthy choice.
            The final step is to register with us where your personal information will be stored on a database with countless others.
            Once you register you will receive and your donor card so that you can carry it with you at all times.
        </p>

        <h2>How can you Donate an Organ?</h2>
        <p class="subtitle"> You can donate your organs when a ‘brain death’ is diagnosed in an intensive care setting while you are connected to a machine.<br><br>
            Brain death is where a person no longer has activity in their brain stem due to a severe brain injury.
            They have permanently lost the potential for consciousness and the capacity to breath.
            When this happens, a machine called a ventilator keeps oxygen circulating through the person’s bloodstream.
            There’s no way of reversing this process and the heart will eventually stop beating, even if a ventilator continues to be used.
            Brain death will always be diagnosed by a panel of expert doctors in an intensive care unit.
        </p>

        <h2>Can I choose to become an organ donor if I have certain medical conditions?</h2>
        <p class="subtitle"> Yes, you may register and in the event of brain death,
            doctors will consider your suitability for donation on an individual basis.
            Remember, even if your organs are unsuitable for transplantation,
            certain tissues can still be transplanted to help other people in need.
        </p>

        <h2> Is there an age limit to becoming an organ donor after death?</h2>
        <p class="subtitle"> According to the Sri Lankan law, you have to be at least 21 years of age to donate your organs after death.
            However this age may change in future to include younger donors if appropriate legislation is passed.<br><br>
            There is no upper age limit.
            However when we get older, all of our internal organs get weaker.
            Therefore, if we transplant weaker organs, the benefit to the recipient is minimal.
            Generally, age above 75 years is not considered for organ donation.
        </p>

        <div class="cards">
            <div class="card">
                <h3> What happens at the time of the Donation?</h3>
                <p>If you die in a way your organs can be donated,
                    our panel of medical staff will access the ODS Register (Database) to see if locate your name.
                    They will then contact your loved ones for the final consent.
                    With all the approvals in place you could go on to save 8 lives.</p>
            </div>

            <div class="card">
                <h3>Will doctors make sure i'm dead before removing my organ?</h3>
                <p>You can only become an organ donor AFTER a panel of expert doctors pronounce you dead.
                    There are strict guidelines governing the confirmation of brain death which are accepted worldwide.</p>
            </div>

            <div class="card">
                <h3>Will there be a disfigurement to the body after i donate my organs following my death?</h3>
                <p>The organ retrieval is done by a team of expert surgeons inside an operating theater just like any other surgery.
                    Therefore, the body is handled with utmost respect.</p>
            </div>

            <div class="card">
                <h3>Will there be any changes or delays to my funeral proceedings?</h3>
                <p>As the time of death is considered as the time of “brain death” confirmation,
                    there won’t be a delay in handing over the body to the relatives after the procedure.
                    There is no need to alter the funeral proceedings and can be conducted according to your religion/beliefs.</p>
            </div>

        </div>
    </section>

    <!-- WHO CAN DONATE -->
    <section class="who">
        <h2>Who Can Donate?</h2>
        <ul>
            <li>✔ Adults of all ages can register.</li>
            <li>✔ Medical professionals determine eligibility.</li>
            <li>✔ Your health determines eligibility, not age.</li>
        </ul>
    </section>

    <!-- CTA + FAQ -->
    <section class="bottom-section">

        <div class="cta">
            <h2>Ready to Save a Life?</h2>
            <p>Register as an Organ Donor Today!</p>

            <a href="donor/register.php">
                <button class="btn">Register Now</button>
            </a>
        </div>

        <div class="faq">
            <h2>Frequently Asked Questions</h2><br>
            <div class="faq-item">
                <h3>Can I change my mind after registering?</h3>
                <p>Yes, you can update your registration at any time.</p>
            </div>
            <div class="faq-item">
                <h3>Is there a cost to become a donor?</h3>
                <p>No, registering as a donor is completely free.</p>
            </div>
            <div class="faq-item">
                <h3>Will my family be notified?</h3>
                <p>Yes, your family will be informed of your decision to donate.</p>
            </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <p>© 2026 Organ Donation System - All rights reserved.</p>
    </footer>

</body>

</html>