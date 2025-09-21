<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Schedules | FitZone Fitness Center</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #1c1c1c; /* Dark background */
            font-family: 'Roboto', sans-serif;
            color: #fff;
        }

        /* Section Styles */
        #classes {
            padding: 100px 0;
            background: linear-gradient(145deg, #222, #444);
            position: relative;
            overflow: hidden;
        }

        #classes h2 {
            font-size: 3.5rem;
            color: #fcbf49; /* Gold color */
            margin-bottom: 20px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.6);
            animation: fadeInDown 1s ease forwards;
        }

        #classes p {
            font-size: 1.25rem;
            color: #d1d1d1;
            margin-bottom: 40px;
            animation: fadeIn 1.2s ease forwards;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
        }

        .class-card {
            background: #333;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .class-card:hover {
            transform: scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.8);
        }

        .class-card img {
            width: 100%;
            height: auto;
            transition: transform 0.3s ease-in-out;
        }

        .class-card:hover img {
            transform: scale(1.1);
        }

        .card-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
        }

        .card-title {
            font-size: 1.75rem;
            color: #fcbf49; /* Gold Color */
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        }

        .card-text {
            font-size: 1rem;
            color: #d1d1d1;
        }

        .class-schedule {
            font-size: 1rem;
            color: #fcbf49;
            margin: 10px 0;
        }

        .btn-signup {
            padding: 10px 20px;
            background-color: #fcbf49;
            color: #1c1c1c;
            border: none;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            border-radius: 30px;
            transition: all 0.3s;
        }

        .btn-signup:hover {
            background-color: #1c1c1c;
            color: #fcbf49;
            transform: scale(1.05);
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            #classes h2 {
                font-size: 2.5rem;
            }

            .class-card {
                margin-bottom: 20px;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
    <section id="classes" class="text-center py-5">
        <div class="container">
            <h2>Our Class Schedules</h2>
            <p>Explore our variety of fitness classes designed to help you reach your fitness goals faster. Get started today!</p>

            <div class="row justify-content-center">
                <!-- Card 1: Cardio Class -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="class-card animate__animated animate__fadeInUp">
                        <img src="assets/images/cardio-class.jpg" alt="Cardio Class" class="card-img-top">
                        <div class="card-body">
                            <h5 class="card-title">Cardio Blast</h5>
                            <p class="card-text">Join our high-intensity cardio sessions to burn calories and increase your stamina.</p>
                            <p class="class-schedule">Mon, Wed, Fri: 7:00 AM - 8:00 AM</p>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Strength Training -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="class-card animate__animated animate__fadeInUp" style="animation-delay: 0.3s;">
                        <img src="assets/images/strength-class.jpg" alt="Strength Training Class" class="card-img-top">
                        <div class="card-body">
                            <h5 class="card-title">Strength Training</h5>
                            <p class="card-text">Build muscle, improve endurance, and get stronger with personalized strength training.</p>
                            <p class="class-schedule">Tue, Thu: 6:00 PM - 7:00 PM</p>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Yoga Class -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="class-card animate__animated animate__fadeInUp" style="animation-delay: 0.6s;">
                        <img src="assets/images/yoga-class.jpg" alt="Yoga Class" class="card-img-top">
                        <div class="card-body">
                            <h5 class="card-title">Yoga for Flexibility</h5>
                            <p class="card-text">Improve your flexibility, balance, and mindfulness with our guided yoga sessions.</p>
                            <p class="class-schedule">Mon, Wed: 6:30 PM - 7:30 PM</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

    <!-- AOS and Animate.css -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.1/aos.js"></script>
    <script>
        AOS.init();
    </script>
</body>

</html>
