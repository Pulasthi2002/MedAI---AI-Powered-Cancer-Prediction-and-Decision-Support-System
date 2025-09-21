<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Events | FitZone</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #111;
            font-family: 'Roboto', sans-serif;
            color: #fff;
            overflow-x: hidden;
        }

        .event-section {
            padding: 80px 0;
            background: radial-gradient(circle at center, #222 0%, #000 100%);
        }

        .event-title {
            font-size: 3.5rem;
            color: #ffcc00;
            text-align: center;
            margin-bottom: 50px;
            text-shadow: 3px 3px 10px rgba(0, 0, 0, 0.7);
            position: relative;
            animation: fadeInDown 1s ease;
        }

        .event-title::after {
            content: "";
            position: absolute;
            width: 80px;
            height: 3px;
            background: #ffcc00;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }

        .event-card {
            background: #333;
            height: 600px;
            border-radius: 12px;
            padding: 20px;
            transition: transform 0.4s, box-shadow 0.4s;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.8);
            color: #fff;
            overflow: hidden;
            position: relative;
            min-height: 700px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .event-card:hover {
            transform: scale(1.05) rotate(-2deg);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.9);
        }

        .event-card img {
            width: 100%;
            height: 300px;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: transform 0.4s ease;
        }

        .event-card:hover img {
            transform: scale(1.1);
        }

        .event-info h5 {
            font-size: 1.8rem;
            color: #ffcc00;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.6);
            transition: color 0.3s;
        }

        .event-info h5:hover {
            color: #ff9900;
        }

        .event-info p {
            font-size: 1rem;
            line-height: 1.6;
            color: #c2c2c2;
            margin-bottom: 15px;
        }

        .event-date,
        .event-time {
            display: inline-block;
            font-size: 1.1rem;
            color: #ff9900;
            padding: 5px 15px;
            border: 1px solid #ff9900;
            border-radius: 8px;
            transition: background 0.3s, color 0.3s;
            text-align: center;
        }

        .event-date:hover,
        .event-time:hover {
            background: #ff9900;
            color: #111;
        }

        .read-more-btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #ffcc00;
            color: #111;
            border-radius: 8px;
            font-weight: 700;
            text-transform: uppercase;
            transition: background 0.3s, transform 0.3s;
            text-align: center;
        }

        .read-more-btn:hover {
            background-color: #ff9900;
            transform: translateY(-3px);
        }

        /* Responsive Grid */
        @media (max-width: 992px) {
            .event-title {
                font-size: 2.8rem;
            }
        }

        @media (max-width: 768px) {
            .event-title {
                font-size: 2.5rem;
            }

            .event-card img {
                height: 200px;
            }
        }

        @media (max-width: 576px) {
            .event-title {
                font-size: 2rem;
            }

            .event-card {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <section class="event-section" id="events">
        <div class="container">
            <h2 class="event-title" data-aos="fade-down">Upcoming Gym Events</h2>
            <div class="row gy-4">
                <!-- Event 1 -->
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="event-card">
                        <img src="assets/images/event1.jpg" alt="Powerlifting Competition">
                        <div class="event-info">
                            <h5>Powerlifting Competition</h5>
                            <p>Push your limits and compete at our annual powerlifting event with participants from all levels.</p>
                            <div>
                                <span class="event-date">March 10, 2024</span>
                                <span class="event-time ms-2">10:00 AM</span>
                            </div>
                        </div>
                        <a href="#" class="read-more-btn mt-3">Read More</a>
                    </div>
                </div>

                <!-- Event 2 -->
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="event-card">
                        <img src="assets/images/event2.jpg" alt="Yoga Workshop">
                        <div class="event-info">
                            <h5>Yoga Workshop</h5>
                            <p>Strengthen your body and calm your mind with our expert-led yoga session open to all levels.</p>
                            <div>
                                <span class="event-date">April 5, 2024</span>
                                <span class="event-time ms-2">8:00 AM</span>
                            </div>
                        </div>
                        <a href="#" class="read-more-btn mt-3">Read More</a>
                    </div>
                </div>

                <!-- Event 3 -->
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="event-card">
                        <img src="assets/images/event3.jpg" alt="HIIT Challenge">
                        <div class="event-info">
                            <h5>HIIT Challenge</h5>
                            <p>Get ready for an intense HIIT workout to burn calories and improve endurance like never before.</p>
                            <div>
                                <span class="event-date">May 15, 2024</span>
                                <span class="event-time ms-2">9:00 AM</span>
                            </div>
                        </div>
                        <a href="#" class="read-more-btn mt-3">Read More</a>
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
