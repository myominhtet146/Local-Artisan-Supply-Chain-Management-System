<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Artisan Hub</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #fcfbf9;
            color: #333;
        }

        /* Navbar Styling */
        .navbar-custom {
            background-color: #4A3525;
            padding: 12px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }

        .search-group {
            background: rgba(255, 255, 255, 0.12);
            border-radius: 25px;
            padding: 2px 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .search-input {
            background: transparent !important;
            border: none !important;
            color: #fff !important;
            box-shadow: none !important;
            font-size: 0.88rem;
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .search-btn {
            background: transparent;
            border: none;
            color: #fff;
            padding: 4px 10px;
        }

        .btn-login {
            background-color: #D4A017;
            color: #ffffff;
            border-radius: 20px;
            padding: 10px 30px;
            font-weight: 500;
            font-size: 0.9rem;
            border: none;
            transition: 0.3s;
            text-decoration: none;
        }

        .btn-login:hover {
            background-color: #b88a10;
            color: #ffffff;
        }

        /* Hero Banner */
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.02)), 
                        url('background.jpg') center/cover no-repeat;
            min-height: 75vh;
            padding: 100px 0;
        }

        /* Category Slider Styling */
        .slider-wrapper {
            position: relative; /* Position relative parent for absolute scroll buttons */
        }

        .movie-slider {
            display: flex;
            gap: 20px;
            overflow-x: auto;
            scroll-behavior: smooth;
            padding: 15px 5px;
        }

        .movie-slider::-webkit-scrollbar {
            display: none;
        }

        .movie-card {
            min-width: 200px;
            position: relative;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .movie-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important
        }

        .movie-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
        }

        .movie-info {
            padding: 12px;
            color: #333;
        }

        /* Overlay & Buttons */
        .scroll-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(74, 53, 37, 0.85);
            border: none;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: 0.3s;
        }

        .scroll-btn:hover {
            background: #D4A017;
            color: #fff;
        }

        .scroll-left { left: -15px; }
        .scroll-right { right: -15px; }

        .overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding-bottom: 15px;
            opacity: 0;
            transition: 0.3s;
        }

        .movie-card:hover .overlay {
            opacity: 1;
        }

    .book-btn {
    margin-bottom: 15px;
    }

    /* Product Cards */
    .product-card {
        transition: transform 0.2s ease;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important
    }

    .product-img {
        height: 220px;
        object-fit: cover;
    }
    /* Dark Brown background for Impact Section */
    .bg-dark-brown {
        background-color: #332317;
    }

    /* Stat card hover effect */
    .stat-card {
        transition: transform 0.2s ease-in-out;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }

    /* Contact Icon Box Fix */
    .contact-icon-box {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Experience Badge Overlay */
    .experience-badge {
        border-left: 5px solid #6F4E37;
    }
    /* Enable Smooth Scrolling for the entire page */
    html {
        scroll-behavior: smooth;
    }

    /* Offset navbar height so content is not hidden under the fixed header */
    section {
        scroll-margin-top: 70px;
    }

    .cart-bounce {
        animation: cartBounce 0.4s ease-in-out;
    }

    @keyframes cartBounce {
        0% { transform: scale(1); }
        50% { transform: scale(1.6); }
        100% { transform: scale(1); }
    }

</style>

</head>