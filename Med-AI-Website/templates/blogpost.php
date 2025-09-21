<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Blog | FitZone</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            color: #fff;
            background-color: #121212;
            overflow-x: hidden;
        }

        .blog-section {
            padding: 80px 0;
            background: radial-gradient(circle at center, #222 0%, #000 100%);
        }

        .blog-title {
            font-size: 3rem;
            color: #ffcc00;
            text-align: center;
            margin-bottom: 50px;
            text-shadow: 3px 3px 15px rgba(0, 0, 0, 0.8);
            position: relative;
        }

        .blog-title::after {
            content: "";
            position: absolute;
            width: 80px;
            height: 3px;
            background: #ffcc00;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }

        .blog-card {
            background: #1e1e1e;
            border-radius: 15px;
            padding: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.6);
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .blog-card:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.8);
        }

        .blog-card img {
            width: 100%;
            height: auto;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 20px;
            transition: transform 0.4s ease;
        }

        .blog-card:hover img {
            transform: scale(1.1);
        }

        .blog-info h4 {
            font-size: 2rem;
            color: #ffcc00;
            text-shadow: 1px 1px 6px rgba(0, 0, 0, 0.6);
            margin-bottom: 15px;
        }

        .blog-info p {
            color: #c4c4c4;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .blog-info .date {
            font-size: 0.9rem;
            color: #ff9900;
            margin-bottom: 10px;
        }

        /* Responsive Grid */
        @media (max-width: 992px) {
            .blog-title {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 768px) {
            .blog-title {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 576px) {
            .blog-card img {
                height: 180px;
            }

            .blog-title {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>

    <section id="blogpost" class="blog-section" >
        <div class="container">
            <h2 class="blog-title" data-aos="fade-down">FitZone Blog</h2>
            <div class="row gy-4">
                <!-- Blog Post 1 -->
                <div class="col-lg-12 col-md-12" data-aos="fade-up" data-aos-delay="100">
                    <div class="blog-card">
                        <img src="assets/images/workout1.jpg" alt="Workout Routine for Beginners">
                        <div class="blog-info">
                            <h4>Workout Routine for Beginners</h4>
                            <p class="date">Posted on: March 5, 2024</p>
                            <p>This is a beginner-friendly workout routine designed to help you get started with fitness. If you're new to the gym or working out at home, this is the perfect routine to kick off your fitness journey. It includes exercises that target all major muscle groups and is designed to be effective and easy to follow.</p>
                            <p>The routine focuses on full-body movements that help build strength, improve cardiovascular health, and increase flexibility. Whether you're looking to lose weight, gain muscle, or simply improve your fitness levels, this routine will help you achieve your goals. Start with a warm-up, then proceed with exercises like squats, push-ups, and planks, and finish off with some stretching.</p>
                            <p>The key to success with this workout is consistency and gradual progression. Start with lighter weights and gradually increase the intensity as you become more comfortable with the movements. Remember to stay hydrated and take rest when needed.</p>
                        </div>
                    </div>
                </div>

                <!-- Blog Post 2 -->
                <div class="col-lg-12 col-md-12" data-aos="fade-up" data-aos-delay="200">
                    <div class="blog-card">
                        <img src="assets/images/mealplan1.jpg" alt="Healthy Meal Plan for the Week">
                        <div class="blog-info">
                            <h4>Healthy Meal Plan for the Week</h4>
                            <p class="date">Posted on: March 8, 2024</p>
                            <p>Eating healthy is a key component of any fitness journey. In this blog post, we present a healthy meal plan for the week, designed to provide your body with the right nutrients to fuel your workouts and recovery. The plan includes a variety of nutrient-dense foods, including lean proteins, whole grains, vegetables, and healthy fats.</p>
                            <p>Meal prepping is a great way to ensure you stay on track with your nutrition goals. This plan provides easy-to-follow recipes that you can prepare in advance and enjoy throughout the week. We recommend prepping your meals in bulk on Sundays, so you have healthy options available for breakfast, lunch, and dinner throughout the week.</p>
                            <p>Each meal in this plan is balanced and portion-controlled, ensuring that you're getting the right amount of calories and nutrients to support your fitness goals. From protein-packed breakfasts to energizing lunches and dinners, this meal plan will help you stay on track with your fitness goals while maintaining a healthy and balanced diet.</p>
                        </div>
                    </div>
                </div>

                <!-- Blog Post 3 -->
                <div class="col-lg-12 col-md-12" data-aos="fade-up" data-aos-delay="300">
                    <div class="blog-card">
                        <img src="assets/images/success1.jpg" alt="Success Story: Transforming My Body">
                        <div class="blog-info">
                            <h4>Success Story: Transforming My Body</h4>
                            <p class="date">Posted on: March 12, 2024</p>
                            <p>Get inspired by this incredible success story of a person who transformed their body and mindset through dedication and hard work. This story highlights the importance of consistency, determination, and the right approach to fitness and nutrition. With the right mindset and commitment, anyone can achieve their fitness goals and create lasting changes in their life.</p>
                            <p>In this post, we follow the journey of a gym-goer who went from being sedentary to becoming a fitness enthusiast. They share the challenges they faced, how they overcame them, and the lessons they learned along the way. Their story serves as a powerful reminder that anyone, no matter where they start, can make significant progress and improve their health.</p>
                            <p>Whether you're just starting or have been on your fitness journey for a while, this success story will motivate you to push through the tough times and keep working toward your goals. It’s proof that with the right mindset, anything is possible.</p>
                        </div>
                    </div>
                </div>

                <!-- Blog Post 4 -->
                <div class="col-lg-12 col-md-12" data-aos="fade-up" data-aos-delay="400">
                    <div class="blog-card">
                        <img src="assets/images/recipe1.jpg" alt="Easy Protein Smoothie Recipe">
                        <div class="blog-info">
                            <h4>Easy Protein Smoothie Recipe</h4>
                            <p class="date">Posted on: March 15, 2024</p>
                            <p>If you're looking for a quick and delicious way to fuel your body after a workout, look no further than this easy protein smoothie recipe. Packed with high-quality protein, healthy fats, and essential vitamins and minerals, this smoothie is perfect for post-workout recovery or as a nutritious snack during the day.</p>
                            <p>The recipe includes simple ingredients like banana, almond milk, protein powder, and peanut butter, which come together to create a smooth, creamy, and satisfying treat. You can easily customize this recipe by adding your favorite fruits, vegetables, or superfoods for added nutrition and flavor.</p>
                            <p>This protein smoothie is not only nutritious but also incredibly convenient. With just a few ingredients and a blender, you can prepare a healthy and delicious snack in no time. It's a great way to replenish your energy levels and promote muscle recovery after an intense workout session.</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.1/dist/aos.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            easing: 'ease-in-out',
            once: true
        });
    </script>

</body>

</html>
