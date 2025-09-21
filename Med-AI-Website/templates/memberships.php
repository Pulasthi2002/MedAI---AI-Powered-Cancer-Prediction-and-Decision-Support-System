<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Training & Membership Plans | FitZone Fitness Center</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        body {
            background-color: #1b1b1b;
            font-family: 'Roboto', sans-serif;
            color: #e1e1e1;
        }

        .section {
            padding: 80px 0;
        }

        .section h2 {
            font-size: 3.5rem;
            color: #ffcc00;
            text-align: center;
            margin-bottom: 40px;
            text-shadow: 3px 3px 10px rgba(0, 0, 0, 0.7);
        }

        .membership-card {
            background: #333;
            border-radius: 12px;
            padding: 20px;
            color: #fff;
            transition: transform 0.4s, box-shadow 0.4s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            height: 100%;
        }

        .membership-card:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.8);
        }

        .membership-icon img {
            width: 80px;
            height: auto;
            margin-bottom: 15px;
        }

        .membership-title {
            font-size: 1.75rem;
            color: #ffcc00;
            margin-bottom: 10px;
            text-transform: uppercase;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.6);
            text-align: center;
        }

        .membership-price {
            font-size: 2rem;
            color: #ff9900;
            margin: 15px 0;
            text-align: center;
        }

        .membership-benefit {
            font-size: 1rem;
            line-height: 1.6;
            color: #c2c2c2;
            text-align: center;
        }

        .membership-card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            transition: opacity 0.3s;
            opacity: 0;
        }

        .membership-card:hover::before {
            opacity: 1;
        }

        /* Responsive */
        @media (max-width: 767px) {
            .section h2 {
                font-size: 2.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Membership Plans Section -->
    <section class="section" id="membership-plans">
        <div class="container">
            <h2>Membership Plans</h2>
            <div class="row justify-content-center">
                <!-- Basic Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images/basic-icon.png" alt="Basic Icon">
                        </div>
                        <div class="membership-title">Basic Membership</div>
                        <p class="membership-price">Rs5999.00</p>
                        <p class="membership-benefit">Access to gym equipment and group classes.</p>
                    </div>
                </div>

                <!-- Standard Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images/standard-icon.png" alt="Standard Icon">
                        </div>
                        <div class="membership-title">Standard Membership</div>
                        <p class="membership-price">Rs9999.00</p>
                        <p class="membership-benefit">Gym access, group classes, and swimming pool access.</p>
                    </div>
                </div>

                <!-- Premium Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images/premium-icon.png" alt="Premium Icon">
                        </div>
                        <div class="membership-title">Premium Membership</div>
                        <p class="membership-price">Rs13999.00</p>
                        <p class="membership-benefit">Includes sauna access and 2 guest passes per month.</p>
                    </div>
                </div>

                <!-- Family Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="800">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images/family-icon.png" alt="Family Icon">
                        </div>
                        <div class="membership-title">Family Membership</div>
                        <p class="membership-price">Rs19999.00</p>
                        <p class="membership-benefit">Access for up to 4 family members, save 15% when joining together.</p>
                    </div>
                </div>

                <!-- Student Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="1000">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images//student-icon.png" alt="Student Icon">
                        </div>
                        <div class="membership-title">Student Membership</div>
                        <p class="membership-price">Rs4999.00</p>
                        <p class="membership-benefit">Full access to facilities, get an extra month with a 6-month signup.</p>
                    </div>
                </div>

                <!-- Corporate Membership -->
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="1200">
                    <div class="membership-card">
                        <div class="membership-icon">
                            <img src="assets/images/corporate-icon.png" alt="Corporate Icon">
                        </div>
                        <div class="membership-title">Corporate Membership</div>
                        <p class="membership-price">Rs12999.00</p>
                        <p class="membership-benefit">Special rates for groups of 10+ and access to all facilities.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>
</body>

</html>
