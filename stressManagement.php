<?php
ob_start();
session_start();
$pageTitle = "Stress Management";

$kzBannerImage = 'images/Pressure of Stress.png';
$kzBannerAlt   = 'KaziMind Wellness Events Calendar';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Titillium+Web:ital,wght@0,200;0,300;0,400;0,600;0,700;0,900;1,200;1,300;1,400;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/indexStyles.min.css">
    <link rel="stylesheet" href="assets/css/h-footer.min.css">
    <link rel="stylesheet" href="assets/css/areasOfFocus.min.css">
    <title>Kazimind - Stress Management</title>
</head>
<style>
/* Reduced font sizes for headers */
.main-heading {
    font-size: 2rem !important;
    margin-bottom: 1rem !important;
}

.sub-heading {
    font-size: 1.4rem !important;
    margin:  0.5rem 0 !important;
}

/* Reduced spacing between sections */
.section-container {
    margin-bottom: .5rem !important;
    padding: .4rem !important;
    height: 20%;
}

/* Reduced paragraph spacing */
.intro-paragraph,
.description {
    margin: 0 !important;
    line-height: 1 !important;
}

/* Contact button spacing */
.contact-button-container {
    margin-top: 2rem !important;
    margin-bottom: 1rem !important;
}

/* Floating Download Button */
.floating-download-btn {
    position: fixed;
    top: 20px;
    left: 20px;
    background: #3498db;
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    z-index: 1000;
    transition: all 0.3s ease;
    cursor: pointer;
}

.floating-download-btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
}

.floating-download-btn i {
    font-size: 24px;
}

.floating-download-btn .tooltip {
    position: absolute;
    top: 50%;
    left: 70px;
    transform: translateY(-50%);
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 14px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.floating-download-btn:hover .tooltip {
    opacity: 1;
    visibility: visible;
    left: 75px;
}

/* Responsive styles for floating button */
@media (max-width: 768px) {
    .floating-download-btn {
        width: 50px;
        height: 50px;
        top: 15px;
        left: 15px;
    }
    
    .floating-download-btn i {
        font-size: 20px;
    }
    
    .floating-download-btn .tooltip {
        font-size: 12px;
        padding: 6px 10px;
    }

    /* Further reduce sizes on mobile */
    .main-heading {
        font-size: 1.8rem !important;
    }
    
    .sub-heading {
        font-size: 1.3rem !important;
    }
    
    .section-container {
        margin-bottom: 1rem !important;
        padding: 0.75rem !important;
    }
    .intro-paragraph{
        margin-bottom: 4rem; 
        font-size: .8rem;
    }
}

@media (max-width: 480px) {
    .main-heading {
        font-size: 1.6rem !important;
    }
    
    .sub-heading {
        font-size: 1.2rem !important;
        margin-bottom: 0;
    }
    .section-container {
        margin-bottom: 0.75rem !important;
        padding: 0.5rem !important;
        height: 20%;
    }
}
</style>

<div class="mainB">
<!-- Floating Download Button -->
<a href="documents/STRESS MANAGEMENT.pdf" class="floating-download-btn" download>
    <i class="fas fa-download"></i>
    <span class="tooltip">Download Information PDF</span>
</a>
    <div class="section-container section scroll-animate">
        <h1 class="main-heading">Understanding Stress</h1>
        <p class="intro-paragraph">
            <strong>Stress</strong> is the body and mind's natural response to demands, challenges or changes. It is a normal part of life and, when managed well, can help us adapt, stay alert, and respond to challenges. At <strong>KaziMind Wellness</strong>, we help individuals understand, manage, and build resilience against stress.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">1. Eustress vs. Distress</h2>
        <p class="description">
            <strong>Eustress</strong> is positive or manageable stress. It can motivate us, improve focus, and encourage us to perform at our best. Examples include preparing for an important presentation, starting a new job, or working toward a personal goal.
        </p>
        <p class="description" style="margin-top: 0.5rem !important;">
            <strong>Distress</strong> occurs when stress becomes excessive, prolonged, or difficult to manage. When left unaddressed, it can affect our emotional, physical, cognitive, and behavioral well-being.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">2. How Stress Manifests: Emotional</h2>
        <p class="description">
            Stress can show up emotionally as <strong>irritability, frustration, anxiety, feeling overwhelmed, or low mood</strong>.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">3. How Stress Manifests: Physical</h2>
        <p class="description">
            Physical signs of stress include <strong>headaches, muscle tension, fatigue, stomach discomfort, or changes in sleep</strong>.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">4. How Stress Manifests: Cognitive</h2>
        <p class="description">
            Cognitively, stress can cause <strong>difficulty concentrating, racing thoughts, forgetfulness, or difficulty making decisions</strong>.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">5. How Stress Manifests: Behavioral</h2>
        <p class="description">
            Behaviorally, stress may lead to <strong>withdrawal, changes in appetite, procrastination, reduced productivity, or increased substance use</strong>.
        </p>
    </div>

    <div class="section-container scroll-animate">
        <h2 class="sub-heading">Recognizing, Managing & Building Resilience</h2>
        <p class="description">
            <strong>Stress is manageable</strong>. With proper recognition of its signs and symptoms, individuals can learn effective strategies to manage stress and begin their <strong>journey to building resilience</strong>.
        </p>
    </div>

    <div class="contact-button-container scroll-animate">
        <a href="contactUs.php" class="contact-button">
            CONTACT US FOR SUPPORT
        </a>
    </div>

</div>

<script src="assets/js/dynamicScroll.js"></script>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>