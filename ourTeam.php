<?php
ob_start();
session_start();
$pageTitle = "Book Now";

$kzBannerImage = 'images/group of girls.webp';
$kzBannerAlt   = 'KaziMind Wellness Team';
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
    <link rel="stylesheet" href="assets/css/indexStyles.min.css">
    <link rel="stylesheet" href="assets/css/h-footer.min.css">
    <title>Kazimind</title>
    <style>
        /* Volunteer section - same theme as team section */
        .volunteer-section {
            background: #fff;
            height: fit-content;
        }
        .volunteer-section .title {
            margin-bottom: 2.5rem;
            color: #1a3a3a;
        }
        /* Keep the current volunteer card look and feel */
        .volunteer-card {
            display: flex;
            align-items: flex-start;
            gap: 2.5rem;
            background: #ffffff;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            border-left: 6px solid #006fd1;
            height: fit-content;
        }
        .volunteer-card .volunteer-photo {
            flex-shrink: 0;
        }
        .volunteer-card .volunteer-photo img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #006fd1;
        }
        .volunteer-card .volunteer-info h3 {
            font-size: 1.8rem;
            color: #1a3a3a;
            margin-bottom: 0.4rem;
        }
        .volunteer-card .volunteer-role {
            display: inline-block;
            font-size: 0.95rem;
            font-weight: 600;
            color: #006fd1;
            background: #e8f4f2;
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            margin-bottom: 1.2rem;
        }
        .volunteer-card .volunteer-bio {
            color: #555;
            line-height: 1.75;
            font-size: 0.97rem;
            margin-bottom: 0.9rem;
        }
        .volunteer-card .volunteer-bio:last-of-type {
            margin-bottom: 0;
        }
        /* One volunteer card per slide */
        .volunteer-slider .swiper-slide {
            height: auto;
            display: flex;
        }
        .volunteer-slider .swiper-slide .volunteer-card {
            width: 100%;
        }
        @media (max-width: 768px) {
            .volunteer-card {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 2rem 1.5rem;
                gap: 1.5rem;
            }
            .volunteer-card .volunteer-photo img {
                width: 140px;
                height: 140px;
            }
        }
    </style>
</head>

<section class="team" id="team">
    <h2 class="title scroll-animate">
        Meet Our Team - Psychologists
    </h2>
    <div class="swiper review-slider scroll-animate">
        <div class="swiper-wrapper">

                    <div class="swiper-slide box">
                        <img src="images/fenis.webp" loading="lazy" alt="">
                        <h3>Fenis Akinyi</h3>
                        <p>
                            clinical counseling psychologist.
                        </p>
                    </div>
                    <div class="swiper-slide box">
                        <img src="images/njoki.webp" loading="lazy" alt="">
                        <h3>Njoki Kamau</h3>
                        <p>
                            Organization Psychologist.
                        </p>
                    </div>
                    <div class="swiper-slide box">
                        <img src="images/mary.webp" loading="lazy" alt="">
                        <h3>Mary Macharia</h3>
                        <p>
                            Family and Marriage Therapist.
                        </p>
                    </div>
                    <div class="swiper-slide box">
                        <img src="images/maryMaiko.webp" loading="lazy" alt="">
                        <h3>Mary Mycle</h3>
                        <p>
                            Spiritual & Psychological Counselor.
                        </p>

                    </div>

                    <div class="swiper-slide box">
                        <img src="images/bridgit.jpeg" loading="lazy" alt="">
                        <h3>Bridgit Mwaniki</h3>
                        <p>
                            Counseling Psychologist
                        </p>
                    </div>
        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>

    <h2 class="title scroll-animate">
        Meet Our Team - Technology and Innovation
    </h2>
    <div class="swiper review-slider scroll-animate">
        <div class="swiper-wrapper">

                    <div class="swiper-slide box">
                        <img src="images/steven.webp" loading="lazy" alt="">
                        <h3>Steven Macharia</h3>
                        <p>
                            Software Engineer
                        </p>
                    </div>

                    <div class="swiper-slide box">
                        <img src="images/irene.webp" loading="lazy" alt="">
                        <h3>Irene Maina</h3>
                        <p>
                            Technology and Innovation Intern
                        </p>
                    </div>

                    <div class="swiper-slide box">
                        <img src="images/ephantas.webp" loading="lazy" alt="">
                        <h3>Ephantus Wamuyu</h3>
                        <p>
                            Graphic Designer And Social Media Manager
                        </p>
                    </div>

                    <div class="swiper-slide box">
                        <img src="images/ken.webp" loading="lazy" alt="">
                        <h3>Ken Kagunda</h3>
                        <p>
                            Chief Technology Officer
                        </p>
                    </div>
        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>

    <!-- Volunteers Section (inside .team for matching theme) -->
    <h2 class="title scroll-animate">
        Meet Our Volunteers
    </h2>
    <div class="swiper volunteer-slider scroll-animate">
        <div class="swiper-wrapper" style="height: fit-content;">
            <div class="swiper-slide" style="height: fit-content;">
                <div class="volunteer-card">
                    <div class="volunteer-photo">
                        <!-- Replace with the actual volunteer photo -->
                        <img src="images/maryNjeri.webp" loading="lazy" alt="Mary Njeri - Volunteer Coordinator">
                    </div>
                    <div class="volunteer-info">
                        <h3>Mary Njeri</h3>
                        <span class="volunteer-role">Volunteer Coordinator | Public Health &amp; Community Wellness Advocate</span>
                        <p class="volunteer-bio">
                            Mary Njeri is a public health professional passionate about mental health wellness, community empowerment, and accessible, people-centred care. She holds a Bachelor&rsquo;s degree in Population Health, a Project Management Certificate, and training in Applied Behavior Analysis (ABA) from the University of Nevada, Reno.
                        </p>
                        <p class="volunteer-bio">
                            As Volunteer Coordinator at Kazimind, Mary is committed to mobilising volunteers, coordinating community outreach initiatives, and building strategic partnerships that advance mental health awareness and well-being across the Mt. Kenya region and beyond.
                        </p>
                        <p class="volunteer-bio">
                            With a strong interest in behavioural science, wellness coordination, and relationship management, she aspires to bridge communities, organisations, and resources to create sustainable impact and healthier, more resilient communities.
                        </p>
                    </div>
                </div>
            </div>

            <!-- To add another volunteer, duplicate the swiper-slide block above
                 and update the photo, name, role, and bio text. -->

        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Swiper for team sections
    var swiper = new Swiper(".review-slider", {
        spaceBetween: 10,
        grabCursor: true,
        loop: true,
        centeredSlides: false,
        autoplay: {
            delay: 4000,
            disableOnInteraction: false,
        },
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        breakpoints: {
            0: { slidesPerView: 1 },
            768: { slidesPerView: 2 },
            1024: { slidesPerView: 3 },
        },
    });

    // Initialize Swiper for volunteers (one card per slide, scrollable with arrows)
    var volunteerSwiper = new Swiper(".volunteer-slider", {
        spaceBetween: 20,
        grabCursor: true,
        loop: false,
        centeredSlides: false,
        autoplay: {
            delay: 6000,
            disableOnInteraction: false,
        },
        navigation: {
            nextEl: ".volunteer-slider .swiper-button-next",
            prevEl: ".volunteer-slider .swiper-button-prev",
        },
        breakpoints: {
            0: { slidesPerView: 1 },
            1024: { slidesPerView: 1 },
        },
    });

    // Scroll animations with reset capability
    const animateElements = document.querySelectorAll('.scroll-animate');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
            } else {
                entry.target.classList.remove('animated');
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    animateElements.forEach(el => observer.observe(el));
});
</script>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>
</body>