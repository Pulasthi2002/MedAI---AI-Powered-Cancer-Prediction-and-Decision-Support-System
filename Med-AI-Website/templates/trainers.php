<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Training & Membership Plans | FitZone Fitness Center</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        body {
            background-color: #1a1a1a;
            font-family: 'Roboto', sans-serif;
            color: #f8f9fa;
        }

        .section {
            padding: 100px 0;
            text-align: center;
        }

        .section h2 {
            font-size: 3rem;
            color: #e0a80d;
            text-shadow: 3px 3px 8px rgba(0, 0, 0, 0.7);
            margin-bottom: 20px;
        }

        /* Card Styles */
        .membership-card, .trainer-card {
            background: #292929;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease-in-out;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.9);
            padding: 30px;
        }

        .trainer-card:hover, .membership-card:hover {
            transform: scale(1.05);
        }

        .trainer-card img, .membership-card img {
            width: 100%;
            height: auto;
            transition: transform 0.5s ease-in-out;
            border-bottom: 2px solid #e0a80d;
        }

        .trainer-card:hover img, .membership-card:hover img {
            transform: scale(1.15);
        }

        .card-title {
            font-size: 1.8rem;
            color: #e0a80d;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.6);
            margin-top: 15px;
        }

        .membership-price {
            font-size: 2.5rem;
            color: #e0a80d;
            margin: 20px 0;
            font-weight: bold;
        }

        .pricing-table .membership-card {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .pricing-table .membership-card:hover {
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8);
        }

        .badge-feature {
            font-size: 1rem;
            background: #333;
            color: #e0a80d;
            padding: 10px 15px;
            border-radius: 20px;
            margin: 5px;
            display: inline-block;
        }

    </style>
</head>

<body>
    <!-- Personal Trainers Section -->
    <section class="section" id="trainers">
        <div class="container">
            <h2 data-aos="fade-up">Meet Our Certified Trainers</h2>
            <div class="row justify-content-center">
                <!-- Trainer 1 -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="trainer-card">
                        <img src="assets/images/trainer1.jpg" alt="Trainer - Ashan Perera">
                        <div class="card-body">
                            <h5 class="card-title">Ashan Perera</h5>
                            <p>Specializes in Weight Loss, Strength Training.</p>
                        </div>
                    </div>
                </div>

                <!-- Trainer 2 -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="trainer-card">
                        <img src="assets/images/trainer2.jpg" alt="Trainer - Sachin Ranasinghe">
                        <div class="card-body">
                            <h5 class="card-title">Sachin Ranasinghe</h5>
                            <p>Specializes in Yoga, Flexibility, and Mindfulness Training.</p>
                        </div>
                    </div>
                </div>

                <!-- Trainer 3 -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="trainer-card">
                        <img src="assets/images/trainer3.jpg" alt="Trainer - Nimal Jayasinghe">
                        <div class="card-body">
                            <h5 class="card-title">Nimal Jayasinghe</h5>
                            <p>Expert in CrossFit, Powerlifting, and HIIT.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.9.1/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS for animations
        AOS.init();

        // GSAP Animations for tougher appearance
        $(document).ready(function() {
            $('.membership-card').each(function(index) {
                gsap.fromTo($(this), { opacity: 0, y: 50 }, { opacity: 1, y: 0, delay: index * 0.2, duration: 0.8 });
            });
        });
    </script>
</body>

</html>
