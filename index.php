<?php
require_once 'config/db.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventHub - Create, Manage & Discover Amazing Events</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        @keyframes pulse-slow {

            0%,
            100% {
                opacity: 0.3;
            }

            50% {
                opacity: 0.8;
            }
        }

        @keyframes slide-in-left {
            from {
                opacity: 0;
                transform: translateX(-100px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slide-in-right {
            from {
                opacity: 0;
                transform: translateX(100px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes zoom-in {
            from {
                opacity: 0;
                transform: scale(0.9);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        .animate-pulse-slow {
            animation: pulse-slow 3s ease-in-out infinite;
        }

        .animate-slide-left {
            animation: slide-in-left 0.8s ease-out;
        }

        .animate-slide-right {
            animation: slide-in-right 0.8s ease-out;
        }

        .animate-zoom {
            animation: zoom-in 0.6s ease-out;
        }

        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hover-glow:hover {
            box-shadow: 0 0 30px rgba(102, 126, 234, 0.5);
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }

        .bg-gradient-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>

<body class="bg-gray-50">

    <!-- Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-calendar-alt text-3xl bg-gradient-custom bg-clip-text text-transparent"></i>
                    <span class="text-2xl font-bold gradient-text">EventHub</span>
                </div>

                <div class="hidden md:flex space-x-8">
                    <a href="#" class="text-gray-700 hover:text-purple-600 transition font-medium">Home</a>
                    <a href="#events" class="text-gray-700 hover:text-purple-600 transition font-medium">Events</a>
                    <a href="#features" class="text-gray-700 hover:text-purple-600 transition font-medium">Features</a>
                    <a href="#contact" class="text-gray-700 hover:text-purple-600 transition font-medium">Contact</a>
                </div>

                <div class="flex space-x-4">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="px-5 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition">
                            Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>auth/login.php" class="px-5 py-2 text-purple-600 border-2 border-purple-600 rounded-lg hover:bg-purple-600 hover:text-white transition">
                            Login
                        </a>
                        <a href="<?php echo BASE_URL; ?>auth/register.php" class="px-5 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition">
                            Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative overflow-hidden bg-gradient-to-br from-purple-50 via-white to-indigo-50 py-20">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden">
            <div class="absolute top-20 left-10 w-72 h-72 bg-purple-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-pulse-slow"></div>
            <div class="absolute bottom-20 right-10 w-96 h-96 bg-indigo-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-pulse-slow" style="animation-delay: 1s;"></div>
        </div>

        <div class="container mx-auto px-6 relative z-10">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="lg:w-1/2 animate-slide-left" data-aos="fade-right">
                    <h1 class="text-5xl lg:text-7xl font-extrabold leading-tight mb-6">
                        <span class="gradient-text">Discover & Manage</span><br>
                        <span class="text-gray-800">Amazing Events</span>
                    </h1>
                    <p class="text-xl text-gray-600 mb-8 leading-relaxed">
                        Create, organize, and book tickets for the most exciting events.
                        Your ultimate platform for event management and discovery.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#events" class="px-8 py-4 bg-gradient-custom text-white rounded-lg font-semibold hover:shadow-xl transition transform hover:scale-105 inline-flex items-center">
                            Explore Events <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="<?php echo BASE_URL; ?>auth/register.php" class="px-8 py-4 border-2 border-purple-600 text-purple-600 rounded-lg font-semibold hover:bg-purple-600 hover:text-white transition">
                                Get Started
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="flex mt-10 space-x-8">
                        <div>
                            <h3 class="text-3xl font-bold text-gray-800">500+</h3>
                            <p class="text-gray-600">Events Hosted</p>
                        </div>
                        <div>
                            <h3 class="text-3xl font-bold text-gray-800">10K+</h3>
                            <p class="text-gray-600">Happy Attendees</p>
                        </div>
                        <div>
                            <h3 class="text-3xl font-bold text-gray-800">50+</h3>
                            <p class="text-gray-600">Organizers</p>
                        </div>
                    </div>
                </div>

                <div class="lg:w-1/2 mt-10 lg:mt-0 animate-slide-right" data-aos="fade-left">
                    <div class="relative">
                        <div class="absolute inset-0 bg-gradient-custom rounded-full filter blur-3xl opacity-20 animate-float"></div>
                        <img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=600&h=500&fit=crop"
                            alt="Event Management"
                            class="relative rounded-2xl shadow-2xl animate-float">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-12" data-aos="fade-up">
                <h2 class="text-4xl font-bold mb-4">
                    <span class="gradient-text">Powerful Features</span>
                </h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Everything you need to create and manage successful events
                </p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="100">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-calendar-alt text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Event Creation</h3>
                    <p class="text-gray-600">Easily create and manage events with detailed descriptions, dates, and locations.</p>
                </div>

                <!-- Feature 2 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="200">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-ticket-alt text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Smart Ticketing</h3>
                    <p class="text-gray-600">Multiple ticket types, dynamic pricing, and real-time availability tracking.</p>
                </div>

                <!-- Feature 3 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="300">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-chart-line text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Analytics Dashboard</h3>
                    <p class="text-gray-600">Track sales, revenue, and attendance with powerful analytics tools.</p>
                </div>

                <!-- Feature 4 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="400">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-users text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Role Management</h3>
                    <p class="text-gray-600">Admin, Organizer, and User roles with specific permissions.</p>
                </div>

                <!-- Feature 5 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="500">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-search text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Smart Search</h3>
                    <p class="text-gray-600">Filter events by date, category, price, and location easily.</p>
                </div>

                <!-- Feature 6 -->
                <div class="bg-gradient-to-br from-purple-50 to-indigo-50 p-8 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="600">
                    <div class="w-16 h-16 bg-gradient-custom rounded-xl flex items-center justify-center mb-6">
                        <i class="fas fa-bell text-2xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Instant Notifications</h3>
                    <p class="text-gray-600">Get real-time updates about bookings and event changes.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Upcoming Events Preview -->
    <!-- Upcoming Events Preview -->
    <section id="events" class="py-20 bg-gray-50">
        <div class="container mx-auto px-6">
            <div class="text-center mb-12" data-aos="fade-up">
                <h2 class="text-4xl font-bold mb-4">
                    <span class="gradient-text">Upcoming Events</span>
                </h2>
                <p class="text-xl text-gray-600">Discover the most exciting events near you</p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php
                // Fetch approved events from database
                $stmt = $pdo->prepare("SELECT e.*, u.name as organizer_name FROM events e 
                                   LEFT JOIN users u ON e.user_id = u.id 
                                   WHERE e.status = 'approved' 
                                   ORDER BY e.event_date ASC LIMIT 3");
                $stmt->execute();
                $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($events) > 0):
                    foreach ($events as $event):
                ?>
                        <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up">
                            <img src="https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=400&h=250&fit=crop"
                                alt="<?php echo $event['title']; ?>"
                                class="w-full h-56 object-cover">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-3">
                                    <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <span class="px-3 py-1 bg-green-100 text-green-600 text-xs rounded-full">Upcoming</span>
                                </div>
                                <p class="text-gray-600 mb-4 line-clamp-2"><?php echo htmlspecialchars(substr($event['description'], 0, 100)); ?>...</p>
                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-calendar mr-2 text-purple-600"></i>
                                        <span><?php echo date('F j, Y', strtotime($event['event_date'])); ?></span>
                                    </div>
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-map-marker-alt mr-2 text-purple-600"></i>
                                        <span><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                    <div class="flex items-center text-gray-500 text-sm">
                                        <i class="fas fa-user mr-2 text-purple-600"></i>
                                        <span>By <?php echo htmlspecialchars($event['organizer_name']); ?></span>
                                    </div>
                                </div>
                                <a href="<?php echo BASE_URL; ?>user/event_detail.php?id=<?php echo $event['id']; ?>"
                                    class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition">
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php
                    endforeach;
                else:
                    ?>
                    <!-- Sample Event Cards - Weddings -->
                    <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="100">
                        <div class="relative">
                            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?w=400&h=250&fit=crop"
                                alt="Wedding Event"
                                class="w-full h-56 object-cover">
                            <div class="absolute top-4 right-4">
                                <span class="px-3 py-1 bg-pink-500 text-white text-xs rounded-full font-semibold">
                                    <i class="fas fa-heart mr-1"></i> Wedding
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-800 mb-2">Royal Wedding Expo 2024</h3>
                            <p class="text-gray-600 mb-4">Experience the ultimate wedding planning event with top vendors, designers, and planners.</p>
                            <div class="space-y-2 mb-4">
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-calendar mr-2 text-pink-500"></i>
                                    <span>December 15, 2024</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-map-marker-alt mr-2 text-pink-500"></i>
                                    <span>Grand Ballroom, NYC</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-tag mr-2 text-pink-500"></i>
                                    <span>Starting from $49</span>
                                </div>
                            </div>
                            <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                                Coming Soon
                            </a>
                        </div>
                    </div>

                    <!-- Sample Event Cards - Birthday -->
                    <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="200">
                        <div class="relative">
                            <img src="https://images.unsplash.com/photo-1464349153735-7db50ed83c84?w=400&h=250&fit=crop"
                                alt="Birthday Party"
                                class="w-full h-56 object-cover">
                            <div class="absolute top-4 right-4">
                                <span class="px-3 py-1 bg-yellow-500 text-white text-xs rounded-full font-semibold">
                                    <i class="fas fa-birthday-cake mr-1"></i> Birthday
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-800 mb-2">Epic Birthday Bash 2024</h3>
                            <p class="text-gray-600 mb-4">Biggest birthday celebration of the year with live music, games, and unlimited fun!</p>
                            <div class="space-y-2 mb-4">
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-calendar mr-2 text-yellow-500"></i>
                                    <span>January 20, 2025</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-map-marker-alt mr-2 text-yellow-500"></i>
                                    <span>Party Palace, LA</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-tag mr-2 text-yellow-500"></i>
                                    <span>Starting from $29</span>
                                </div>
                            </div>
                            <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                                Coming Soon
                            </a>
                        </div>
                    </div>

                    <!-- Sample Event Cards - Conference -->
                    <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="300">
                        <div class="relative">
                            <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=400&h=250&fit=crop"
                                alt="Conference"
                                class="w-full h-56 object-cover">
                            <div class="absolute top-4 right-4">
                                <span class="px-3 py-1 bg-blue-500 text-white text-xs rounded-full font-semibold">
                                    <i class="fas fa-chalkboard-user mr-1"></i> Conference
                                </span>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-800 mb-2">Tech Innovation Summit 2025</h3>
                            <p class="text-gray-600 mb-4">Join industry leaders and innovators at the biggest tech conference of the year.</p>
                            <div class="space-y-2 mb-4">
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-calendar mr-2 text-blue-500"></i>
                                    <span>February 10-12, 2025</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-map-marker-alt mr-2 text-blue-500"></i>
                                    <span>Convention Center, SF</span>
                                </div>
                                <div class="flex items-center text-gray-500 text-sm">
                                    <i class="fas fa-tag mr-2 text-blue-500"></i>
                                    <span>Starting from $149</span>
                                </div>
                            </div>
                            <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                                Coming Soon
                            </a>
                        </div>
                    </div>
            </div>

            <!-- More Sample Events Row -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8 mt-8">
                <!-- Music Concert -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="400">
                    <div class="relative">
                        <img src="https://images.unsplash.com/photo-1459749411175-04bf5292ceea?w=400&h=250&fit=crop"
                            alt="Music Concert"
                            class="w-full h-56 object-cover">
                        <div class="absolute top-4 right-4">
                            <span class="px-3 py-1 bg-purple-500 text-white text-xs rounded-full font-semibold">
                                <i class="fas fa-music mr-1"></i> Concert
                            </span>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Summer Music Festival 2025</h3>
                        <p class="text-gray-600 mb-4">Top artists, amazing vibes, and unforgettable performances under the stars.</p>
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-calendar mr-2 text-purple-500"></i>
                                <span>July 15-17, 2025</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-map-marker-alt mr-2 text-purple-500"></i>
                                <span>Central Park, NYC</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-tag mr-2 text-purple-500"></i>
                                <span>Starting from $79</span>
                            </div>
                        </div>
                        <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                            Coming Soon
                        </a>
                    </div>
                </div>

                <!-- Workshop -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="500">
                    <div class="relative">
                        <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?w=400&h=250&fit=crop"
                            alt="Workshop"
                            class="w-full h-56 object-cover">
                        <div class="absolute top-4 right-4">
                            <span class="px-3 py-1 bg-green-500 text-white text-xs rounded-full font-semibold">
                                <i class="fas fa-laptop-code mr-1"></i> Workshop
                            </span>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Digital Marketing Masterclass</h3>
                        <p class="text-gray-600 mb-4">Learn from experts and master the art of digital marketing in this hands-on workshop.</p>
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-calendar mr-2 text-green-500"></i>
                                <span>March 5, 2025</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-map-marker-alt mr-2 text-green-500"></i>
                                <span>Online Event</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-tag mr-2 text-green-500"></i>
                                <span>Free Entry</span>
                            </div>
                        </div>
                        <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                            Coming Soon
                        </a>
                    </div>
                </div>

                <!-- Charity Event -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-lg card-hover" data-aos="fade-up" data-aos-delay="600">
                    <div class="relative">
                        <img src="https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?w=400&h=250&fit=crop"
                            alt="Charity Event"
                            class="w-full h-56 object-cover">
                        <div class="absolute top-4 right-4">
                            <span class="px-3 py-1 bg-red-500 text-white text-xs rounded-full font-semibold">
                                <i class="fas fa-heart mr-1"></i> Charity
                            </span>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Hope Gala 2025</h3>
                        <p class="text-gray-600 mb-4">Join us for an evening of giving back - dinner, auctions, and entertainment for a cause.</p>
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-calendar mr-2 text-red-500"></i>
                                <span>April 22, 2025</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                                <span>Grand Hotel, Chicago</span>
                            </div>
                            <div class="flex items-center text-gray-500 text-sm">
                                <i class="fas fa-tag mr-2 text-red-500"></i>
                                <span>Donation Based</span>
                            </div>
                        </div>
                        <a href="#" class="block text-center px-4 py-2 bg-gradient-custom text-white rounded-lg hover:shadow-lg transition opacity-50 cursor-not-allowed">
                            Coming Soon
                        </a>
                    </div>
                </div>
            </div>

            <!-- Message for empty state -->
            <div class="text-center mt-8" data-aos="fade-up">
                <div class="inline-block bg-purple-100 rounded-full px-6 py-3">
                    <p class="text-purple-700 font-medium">
                        <i class="fas fa-star mr-2"></i>
                        Be the first to add real events! These are sample events to show you what's possible.
                        <i class="fas fa-star ml-2"></i>
                    </p>
                </div>
            </div>
        <?php endif; ?>
        </div>

        <div class="text-center mt-12">
            <a href="<?php echo BASE_URL; ?>auth/register.php" class="inline-flex items-center px-8 py-3 bg-gradient-custom text-white rounded-lg font-semibold hover:shadow-xl transition transform hover:scale-105">
                View All Events <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-20 bg-gradient-custom">
        <div class="container mx-auto px-6">
            <div class="grid md:grid-cols-4 gap-8 text-center text-white">
                <div data-aos="fade-up">
                    <i class="fas fa-calendar-check text-5xl mb-4"></i>
                    <h3 class="text-4xl font-bold mb-2">500+</h3>
                    <p class="text-lg opacity-90">Events Completed</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="100">
                    <i class="fas fa-users text-5xl mb-4"></i>
                    <h3 class="text-4xl font-bold mb-2">10K+</h3>
                    <p class="text-lg opacity-90">Happy Attendees</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="200">
                    <i class="fas fa-building text-5xl mb-4"></i>
                    <h3 class="text-4xl font-bold mb-2">50+</h3>
                    <p class="text-lg opacity-90">Organizers</p>
                </div>
                <div data-aos="fade-up" data-aos-delay="300">
                    <i class="fas fa-ticket-alt text-5xl mb-4"></i>
                    <h3 class="text-4xl font-bold mb-2">15K+</h3>
                    <p class="text-lg opacity-90">Tickets Sold</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-12" data-aos="fade-up">
                <h2 class="text-4xl font-bold mb-4">
                    <span class="gradient-text">What People Say</span>
                </h2>
                <p class="text-xl text-gray-600">Trusted by thousands of users worldwide</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <div class="bg-gray-50 p-6 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="100">
                    <div class="flex items-center mb-4">
                        <img src="https://randomuser.me/api/portraits/women/1.jpg" alt="User" class="w-12 h-12 rounded-full mr-4">
                        <div>
                            <h4 class="font-bold text-gray-800">Sarah Johnson</h4>
                            <div class="text-yellow-400">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Amazing platform! Booked tickets for a concert and the process was super smooth."</p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="200">
                    <div class="flex items-center mb-4">
                        <img src="https://randomuser.me/api/portraits/men/2.jpg" alt="User" class="w-12 h-12 rounded-full mr-4">
                        <div>
                            <h4 class="font-bold text-gray-800">Michael Chen</h4>
                            <div class="text-yellow-400">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"As an organizer, this platform makes event management so easy and efficient."</p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl card-hover" data-aos="fade-up" data-aos-delay="300">
                    <div class="flex items-center mb-4">
                        <img src="https://randomuser.me/api/portraits/women/3.jpg" alt="User" class="w-12 h-12 rounded-full mr-4">
                        <div>
                            <h4 class="font-bold text-gray-800">Emily Rodriguez</h4>
                            <div class="text-yellow-400">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Love the variety of events! Found so many amazing experiences through EventHub."</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section id="contact" class="py-20 bg-gray-900">
        <div class="container mx-auto px-6 text-center">
            <h2 class="text-4xl font-bold text-white mb-4" data-aos="fade-up">Ready to Get Started?</h2>
            <p class="text-xl text-gray-300 mb-8 max-w-2xl mx-auto" data-aos="fade-up" data-aos-delay="100">
                Join thousands of event organizers and attendees on EventHub today!
            </p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="<?php echo BASE_URL; ?>auth/register.php" class="inline-flex items-center px-8 py-4 bg-gradient-custom text-white rounded-lg font-semibold hover:shadow-xl transition transform hover:scale-105" data-aos="fade-up" data-aos-delay="200">
                    Create Free Account <i class="fas fa-arrow-right ml-2"></i>
                </a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>user/events.php" class="inline-flex items-center px-8 py-4 bg-gradient-custom text-white rounded-lg font-semibold hover:shadow-xl transition transform hover:scale-105" data-aos="fade-up" data-aos-delay="200">
                    Explore Events Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12 border-t border-gray-800">
        <div class="container mx-auto px-6">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <i class="fas fa-calendar-alt text-2xl bg-gradient-custom bg-clip-text text-transparent"></i>
                        <span class="text-xl font-bold gradient-text">EventHub</span>
                    </div>
                    <p class="text-gray-400">Your ultimate platform for event management and ticket booking.</p>
                </div>

                <div>
                    <h4 class="font-bold text-lg mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">About Us</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">Contact</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">Privacy Policy</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">Terms of Service</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-lg mb-4">Support</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">Help Center</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">FAQs</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-purple-400 transition">Refund Policy</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-lg mb-4">Follow Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-purple-600 transition">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> EventHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- AOS Script -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });
    </script>

</body>

</html>