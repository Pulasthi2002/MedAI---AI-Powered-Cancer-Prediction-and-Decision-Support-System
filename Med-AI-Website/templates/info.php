<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Programs - FitZone Fitness Center</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@700&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.css">
    <!-- Additional Animation Library -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

    <style>
        body {
            font-family: 'Roboto Condensed', sans-serif;
            background-color: #0a0a0a;
            color: #fff;
            overflow-x: hidden;
        }

        .programs-section {
            padding: 80px 0;
            background: linear-gradient(to bottom, #111, #222);
            position: relative;
            z-index: 1;
        }

        .programs-section:after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: -1;
        }

        /* Card styling with a tough, modern look */
        .program-card {
            background: rgba(20, 20, 20, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.1);
            height: 600px;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            transition: transform 0.4s, box-shadow 0.4s;
        }

        .program-card:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.8);
        }

        .program-image {
            width: 100%;
            height: 300px;
            background-size: cover;
            background-position: center;
            border-bottom: 2px solid #f26a4b;
            position: relative;
            filter: brightness(0.7);
        }

        .program-image:before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #fff;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 0 0 10px rgba(0, 0, 0, 0.7);
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
        }

        .program-card:hover .program-image:before {
            opacity: 1;
        }

        .program-title {
            font-size: 1.8rem;
            color: #f26a4b;
            text-align: center;
            margin: 15px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .program-description {
            color: #d0d0d0;
            text-align: center;
            padding: 0 20px 20px;
            font-size: 1.1rem;
            transition: color 0.3s ease-in-out;
        }

        .program-card:hover .program-description {
            color: #f26a4b;
        }

        .programs-header {
            text-align: center;
            font-size: 3.2rem;
            color: #f2f2f2;
            margin-bottom: 50px;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 0px 3px 6px rgba(0, 0, 0, 0.6);
            animation: fadeInUp 1s ease-out;
        }

        /* New section styles */
        .new-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #ff4e00, #6e2b0e);
            color: white;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            margin-top: 50px;
        }

        .new-section h2 {
            font-size: 2.8rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 30px;
            font-weight: 700;
            animation: fadeInUp 1s ease-out;
        }

        .new-section p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .new-section .btn {
            background-color: #f26a4b;
            color: white;
            padding: 10px 20px;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: background-color 0.3s ease;
        }

        .new-section .btn:hover {
            background-color: #ff8033;
        }

        /* Animation Styling */
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(50px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        [data-aos] {
            opacity: 0;
        }

        [data-aos].aos-animate {
            opacity: 1;
        }
    </style>
</head>

<body data-aos-easing="ease-in-out" data-aos-duration="700" data-aos-delay="0">

    <!-- Programs Section -->
    <section class="programs-section">
        <div class="container">
            <h2 class="programs-header animate__animated animate__fadeInDown" data-aos="fade-down">Our Fitness Programs</h2>
            <div class="row g-4">
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="100">
                    <div class="program-card">
                        <div class="program-image" style="background-image: url('assets/images/fitness-program.jpg');"></div>
                        <h3 class="program-title">Personalized Training</h3>
                        <p class="program-description">Get one-on-one coaching to achieve your personal fitness goals faster with tailored guidance.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="200">
                    <div class="program-card">
                        <div class="program-image" style="background-image: url('assets/images/group-class.jpg');"></div>
                        <h3 class="program-title">Group Classes</h3>
                        <p class="program-description">Join our dynamic group classes for strength, cardio, and flexibility training with motivating trainers.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
                    <div class="program-card">
                        <div class="program-image" style="background-image: url('assets/images/nutrition.jpg');"></div>
                        <h3 class="program-title">Nutrition Counseling</h3>
                        <p class="program-description">Receive expert advice on diet and nutrition to complement your fitness routine and boost results.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="400">
                    <div class="program-card">
                        <div class="program-image" style="background-image: url('assets/images/equipment.jpg');"></div>
                        <h3 class="program-title">State-of-the-Art Equipment</h3>
                        <p class="program-description">Work out with top-notch equipment to ensure effective and efficient training sessions.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="500">
                    <div class="program-card">
                        <div class="program-image" style="background-image: url('assets/images/fitness.jpg');"></div>
                        <h3 class="program-title">Strength and Conditioning</h3>
                        <p class="program-description">Build muscle and endurance with our specialized programs focusing on strength and conditioning.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- New Section -->
    <section class="new-section">
        <h2>Unlock Your Potential</h2>
        <p>Join us today and take the first step toward a stronger, healthier you. Whether you're a beginner or a seasoned athlete, our expert coaches and state-of-the-art facilities will help you reach your goals faster.</p>
        <a href="login.php" class="btn">Get Started</a>
    </section>

    <!-- AOS and Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.js"></script>
    <script>
        AOS.init();
    </script>
</body>

</html>
