<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUMIÈRE — Cairo</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400;1,600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --gold: #C9A84C;
            --gold-light: #E8C97A;
            --gold-pale: #F5E6C0;
            --gold-dim: rgba(201, 168, 76, 0.08);
            --black: #080808;
            --black-soft: #0E0E0E;
            --black-card: #131313;
            --black-mid: #1A1A1A;
            --white: #F8F4ED;
            --white-dim: rgba(248, 244, 237, 0.65);
            --white-faint: rgba(248, 244, 237, 0.35);
            --border-gold: rgba(201, 168, 76, 0.22);
            --border-gold-strong: rgba(201, 168, 76, 0.45);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: var(--black);
            color: var(--white);
            overflow-x: hidden;
        }

        /* ── SCROLLBAR ── */
        ::-webkit-scrollbar {
            width: 4px;
        }

        ::-webkit-scrollbar-track {
            background: var(--black);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gold);
            border-radius: 2px;
        }

        /* ── NAV ── */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.4rem 5rem;
            background: rgba(8, 8, 8, 0.88);
            backdrop-filter: blur(20px) saturate(1.4);
            border-bottom: 1px solid var(--border-gold);
            transition: padding 0.4s ease;
        }

        .nav-logo {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.7rem;
            font-weight: 300;
            letter-spacing: 10px;
            color: var(--gold);
            text-decoration: none;
            font-style: italic;
        }

        .nav-links {
            display: flex;
            gap: 2.8rem;
            list-style: none;
        }

        .nav-links a {
            font-size: 0.68rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--white-dim);
            text-decoration: none;
            transition: color 0.3s;
            position: relative;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--gold);
            transform: scaleX(0);
            transition: transform 0.3s;
        }

        .nav-links a:hover {
            color: var(--gold);
        }

        .nav-links a:hover::after {
            transform: scaleX(1);
        }

        .nav-btn {
            font-family: 'Montserrat', sans-serif;
            font-size: 0.68rem;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            padding: 0.7rem 2rem;
            background: transparent;
            color: var(--gold);
            border: 1px solid var(--border-gold-strong);
            cursor: pointer;
            transition: all 0.35s;
        }

        .nav-btn:hover {
            background: var(--gold);
            color: var(--black);
            border-color: var(--gold);
        }

        /* ── HERO ── */
        .hero {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background:
                linear-gradient(to bottom, rgba(8, 8, 8, 0.55) 0%, rgba(8, 8, 8, 0.35) 40%, rgba(8, 8, 8, 0.75) 100%),
                url('https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=2000&q=90') center/cover no-repeat;
        }

        /* Subtle vignette */
        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse at center, transparent 50%, rgba(8, 8, 8, 0.6) 100%);
            pointer-events: none;
        }

        .hero-bg-lines {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(201, 168, 76, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201, 168, 76, 0.03) 1px, transparent 1px);
            background-size: 80px 80px;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .hero-ornament {
            font-family: 'Cormorant Garamond', serif;
            font-size: 0.62rem;
            letter-spacing: 7px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 2.2rem;
            display: flex;
            align-items: center;
            gap: 1.8rem;
            animation: fadeUp 1s 0.1s ease both;
        }

        .hero-ornament::before,
        .hero-ornament::after {
            content: '';
            display: block;
            width: 70px;
            height: 1px;
            background: linear-gradient(to right, transparent, var(--gold));
            opacity: 0.6;
        }

        .hero-ornament::after {
            background: linear-gradient(to left, transparent, var(--gold));
        }

        .hero h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(3.8rem, 9vw, 8rem);
            font-weight: 300;
            letter-spacing: 3px;
            text-align: center;
            line-height: 1.0;
            color: var(--white);
            animation: fadeUp 1.2s 0.2s ease both;
            text-shadow: 0 4px 40px rgba(0, 0, 0, 0.5);
        }

        .hero h1 em {
            font-style: italic;
            color: var(--gold);
            display: block;
            font-weight: 300;
        }

        .hero-sub {
            margin-top: 1.8rem;
            font-size: 0.68rem;
            letter-spacing: 5px;
            text-transform: uppercase;
            color: var(--white-dim);
            text-align: center;
            animation: fadeUp 1.2s 0.35s ease both;
        }

        .hero-divider {
            width: 1px;
            height: 50px;
            background: linear-gradient(to bottom, var(--gold), transparent);
            margin: 2rem auto 0;
            animation: fadeUp 1.2s 0.4s ease both;
            opacity: 0.5;
        }

        .hero-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1.2rem;
            animation: fadeUp 1.2s 0.5s ease both;
        }

        .btn-primary {
            padding: 1rem 2.8rem;
            background: var(--gold);
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            transition: all 0.35s;
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--gold-light);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.35s ease;
        }

        .btn-primary:hover::before {
            transform: scaleX(1);
        }

        .btn-primary span {
            position: relative;
            z-index: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(201, 168, 76, 0.3);
        }

        .btn-outline {
            padding: 1rem 2.8rem;
            background: transparent;
            color: var(--white);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.65rem;
            font-weight: 500;
            letter-spacing: 3px;
            text-transform: uppercase;
            border: 1px solid rgba(248, 244, 237, 0.25);
            cursor: pointer;
            transition: all 0.35s;
        }

        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-2px);
        }

        .hero-scroll {
            position: absolute;
            bottom: 3rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.55rem;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--white-faint);
            animation: fadeInSlow 2s 1.5s ease both;
            z-index: 1;
        }

        .hero-scroll::after {
            content: '';
            width: 1px;
            height: 50px;
            background: linear-gradient(to bottom, rgba(201, 168, 76, 0.6), transparent);
            animation: scrollLine 2s ease infinite;
        }

        @keyframes scrollLine {
            0% {
                transform: scaleY(0);
                transform-origin: top;
            }

            50% {
                transform: scaleY(1);
                transform-origin: top;
            }

            51% {
                transform: scaleY(1);
                transform-origin: bottom;
            }

            100% {
                transform: scaleY(0);
                transform-origin: bottom;
            }
        }

        /* ── BOOKING BAR ── */
        .booking-bar {
            background: var(--black-card);
            border-top: 1px solid var(--border-gold);
            border-bottom: 1px solid var(--border-gold);
            padding: 0 5rem;
            display: flex;
            align-items: stretch;
        }

        .booking-field {
            flex: 1;
            padding: 1.6rem 2rem;
            border-right: 1px solid var(--border-gold);
            transition: background 0.3s;
        }

        .booking-field:hover {
            background: rgba(201, 168, 76, 0.03);
        }

        .booking-field:last-of-type {
            border-right: none;
        }

        .booking-field label {
            display: block;
            font-size: 0.55rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 0.5rem;
        }

        .booking-field input,
        .booking-field select {
            background: transparent;
            border: none;
            outline: none;
            color: var(--white);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.88rem;
            width: 100%;
        }

        .booking-field select option {
            background: var(--black-card);
        }

        .booking-submit {
            flex-shrink: 0;
            align-self: center;
            margin: 1rem 1.5rem;
            padding: 1rem 2.2rem;
            background: var(--gold);
            color: var(--black);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .booking-submit:hover {
            background: var(--gold-light);
            transform: translateY(-1px);
        }

        /* ── SECTIONS ── */
        section {
            padding: 7rem 5rem;
        }

        .section-label {
            font-size: 0.58rem;
            letter-spacing: 5px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .section-label::after {
            content: '';
            flex: 0 0 35px;
            height: 1px;
            background: var(--gold);
            opacity: 0.4;
        }

        .section-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.4rem, 4vw, 3.4rem);
            font-weight: 300;
            color: var(--white);
            line-height: 1.15;
        }

        .section-title em {
            font-style: italic;
            color: var(--gold);
        }

        /* ── ABOUT ── */
        .about {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 7rem;
            align-items: center;
        }

        .about-image {
            position: relative;
            aspect-ratio: 4/5;
            border: 1px solid var(--border-gold);
            overflow: hidden;
        }

        /* Decorative corner frame */
        .about-image::before {
            content: '';
            position: absolute;
            inset: 12px;
            z-index: 1;
            pointer-events: none;
            border: 1px solid rgba(201, 168, 76, 0.2);
        }

        .about-image-inner {
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=900&q=90') center/cover no-repeat;
            transition: transform 0.8s ease;
        }

        .about-image:hover .about-image-inner {
            transform: scale(1.04);
        }

        /* Gold overlay shimmer on hover */
        .about-image::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(201, 168, 76, 0.05) 0%, transparent 60%);
            pointer-events: none;
        }

        .about-badge {
            position: absolute;
            bottom: -1.8rem;
            right: -1.8rem;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--gold);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 6px solid var(--black);
            box-shadow: 0 0 0 1px var(--gold);
            z-index: 2;
        }

        .about-badge-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 600;
            color: var(--black);
            line-height: 1;
        }

        .about-badge-text {
            font-size: 0.48rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--black);
            font-weight: 600;
            text-align: center;
            line-height: 1.4;
        }

        .about-text p {
            color: var(--white-dim);
            font-size: 0.88rem;
            line-height: 2;
            margin-bottom: 1.5rem;
        }

        .about-stats {
            display: flex;
            gap: 3rem;
            margin-top: 2.5rem;
            padding-top: 2.5rem;
            border-top: 1px solid var(--border-gold);
        }

        .stat-num {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.6rem;
            font-weight: 300;
            color: var(--gold);
            line-height: 1;
        }

        .stat-label {
            font-size: 0.58rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--white-faint);
            margin-top: 0.4rem;
        }

        /* ── ROOMS ── */
        .rooms-section {
            background: var(--black-soft);
        }

        .rooms-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 4rem;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
        }

        .room-card {
            background: var(--black-card);
            border: 1px solid var(--border-gold);
            position: relative;
            overflow: hidden;
            transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.45s ease;
            cursor: pointer;
        }

        .room-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 24px 80px rgba(201, 168, 76, 0.14);
            border-color: var(--border-gold-strong);
            z-index: 2;
        }

        .room-card.featured {
            grid-column: span 2;
        }

        .room-visual {
            aspect-ratio: 16/9;
            background: var(--black-mid);
            position: relative;
            overflow: hidden;
        }

        .room-card.featured .room-visual {
            aspect-ratio: 16/7;
        }

        .room-visual-bg {
            position: absolute;
            inset: 0;
            transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Gradient overlay on room images */
        .room-visual::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(8, 8, 8, 0.5) 0%, transparent 60%);
            pointer-events: none;
        }

        .room-card:hover .room-visual-bg {
            transform: scale(1.06);
        }

        .room-visual-bg.suite {
            background: url('https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=1400&q=90') center/cover no-repeat;
        }

        .room-visual-bg.deluxe {
            background: url('https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=1000&q=90') center/cover no-repeat;
        }

        .room-visual-bg.classic {
            background: url('https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000&q=90') center/cover no-repeat;
        }

        .room-tag {
            position: absolute;
            top: 1.2rem;
            left: 1.2rem;
            z-index: 2;
            font-size: 0.52rem;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            padding: 0.38rem 1rem;
            background: var(--gold);
            color: var(--black);
            font-weight: 600;
        }

        .room-info {
            padding: 1.8rem 1.6rem;
        }

        .room-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.45rem;
            font-weight: 400;
            color: var(--white);
            margin-bottom: 0.6rem;
        }

        .room-card.featured .room-name {
            font-size: 1.9rem;
        }

        .room-desc {
            font-size: 0.76rem;
            color: var(--white-dim);
            line-height: 1.75;
            margin-bottom: 1.4rem;
        }

        .room-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 1rem;
            border-top: 1px solid var(--border-gold);
        }

        .room-price {
            font-family: 'Cormorant Garamond', serif;
        }

        .room-price-num {
            font-size: 1.7rem;
            color: var(--gold);
        }

        .room-price-label {
            font-size: 0.55rem;
            letter-spacing: 2px;
            color: var(--white-faint);
            text-transform: uppercase;
        }

        .room-link {
            font-size: 0.58rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: gap 0.3s;
        }

        .room-link:hover {
            gap: 0.9rem;
        }

        /* ── AMENITIES ── */
        .amenities-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            margin-top: 4rem;
            border: 1px solid var(--border-gold);
        }

        .amenity {
            padding: 3rem 2rem;
            background: var(--black-card);
            border-right: 1px solid var(--border-gold);
            text-align: center;
            transition: background 0.35s, transform 0.35s;
            position: relative;
            overflow: hidden;
        }

        .amenity::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(201, 168, 76, 0.05), transparent);
            opacity: 0;
            transition: opacity 0.35s;
        }

        .amenity:hover::before {
            opacity: 1;
        }

        .amenity:last-child {
            border-right: none;
        }

        .amenity:hover {
            background: var(--black-mid);
            transform: translateY(-4px);
        }

        .amenity-icon {
            font-size: 2.2rem;
            color: var(--gold);
            margin-bottom: 1.4rem;
            font-family: 'Cormorant Garamond', serif;
            font-style: italic;
            display: block;
            transition: transform 0.35s;
        }

        .amenity:hover .amenity-icon {
            transform: scale(1.15);
        }

        .amenity-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.25rem;
            color: var(--white);
            margin-bottom: 0.7rem;
        }

        .amenity-desc {
            font-size: 0.72rem;
            color: var(--white-dim);
            line-height: 1.65;
        }

        /* ── GALLERY ── */
        .gallery-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            grid-template-rows: 240px 240px;
            gap: 4px;
            margin-top: 4rem;
        }

        .gallery-item {
            overflow: hidden;
            position: relative;
            cursor: pointer;
        }

        .gallery-item:first-child {
            grid-row: span 2;
        }

        .gallery-bg {
            position: absolute;
            inset: 0;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .gallery-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(8, 8, 8, 0.65) 0%, transparent 50%);
            opacity: 0.7;
            transition: opacity 0.4s;
        }

        .gallery-item:hover .gallery-overlay {
            opacity: 0.4;
        }

        .gallery-item:hover .gallery-bg {
            transform: scale(1.08);
        }

        .gallery-bg.g1 {
            background: url('https://images.unsplash.com/photo-1561501900-3701fa6a0864?w=1400&q=90') center/cover no-repeat;
        }

        .gallery-bg.g2 {
            background: url('https://images.unsplash.com/photo-1445019980597-93fa8acb246c?w=900&q=90') center/cover no-repeat;
        }

        .gallery-bg.g3 {
            background: url('https://images.unsplash.com/photo-1600334129128-685c5582fd35?w=900&q=90') center/cover no-repeat;
        }

        .gallery-bg.g4 {
            background: url('https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=90') center/cover no-repeat;
        }

        .gallery-bg.g5 {
            background: url('https://images.unsplash.com/photo-1540555700478-4be289fbecef?w=900&q=90') center/cover no-repeat;
        }

        .gallery-label {
            position: absolute;
            bottom: 1.2rem;
            left: 1.4rem;
            z-index: 2;
            font-family: 'Cormorant Garamond', serif;
            font-size: 0.9rem;
            font-style: italic;
            color: rgba(248, 244, 237, 0.75);
            letter-spacing: 2px;
            transition: color 0.3s;
        }

        .gallery-item:first-child .gallery-label {
            font-size: 1.6rem;
            color: rgba(201, 168, 76, 0.8);
        }

        .gallery-item:hover .gallery-label {
            color: var(--gold);
        }

        /* ── TESTIMONIALS ── */
        .testimonials-section {
            background: var(--black-card);
            padding: 7rem 5rem;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2px;
            margin-top: 4rem;
        }

        .testimonial {
            padding: 2.5rem 2rem;
            border: 1px solid var(--border-gold);
            position: relative;
            background: var(--black);
            transition: border-color 0.35s, background 0.35s;
        }

        .testimonial:hover {
            border-color: var(--border-gold-strong);
            background: var(--black-mid);
        }

        .testimonial::before {
            content: '\201C';
            font-family: 'Cormorant Garamond', serif;
            font-size: 6rem;
            color: rgba(201, 168, 76, 0.1);
            position: absolute;
            top: -1rem;
            left: 1.5rem;
            line-height: 1;
            pointer-events: none;
        }

        .testimonial-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.05rem;
            font-style: italic;
            color: var(--white-dim);
            line-height: 1.85;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .author-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), #8B6914);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--black);
            letter-spacing: 1px;
            flex-shrink: 0;
        }

        .author-name {
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            color: var(--white);
            text-transform: uppercase;
        }

        .author-country {
            font-size: 0.62rem;
            color: var(--white-faint);
            margin-top: 3px;
        }

        .stars {
            color: var(--gold);
            font-size: 0.65rem;
            letter-spacing: 3px;
            margin-bottom: 1.2rem;
        }

        /* ── CONTACT ── */
        .contact-inner {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 7rem;
            align-items: start;
        }

        .contact-info p {
            color: var(--white-dim);
            font-size: 0.88rem;
            line-height: 2;
            margin-bottom: 2.5rem;
        }

        .contact-detail {
            margin-bottom: 1.8rem;
        }

        .contact-detail-label {
            font-size: 0.55rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 0.5rem;
        }

        .contact-detail-value {
            font-size: 0.88rem;
            color: var(--white);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: 0.55rem;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 0.6rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.9rem 1.2rem;
            background: var(--black-mid);
            border: 1px solid var(--border-gold);
            color: var(--white);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.85rem;
            outline: none;
            transition: border-color 0.3s, background 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--gold);
            background: rgba(201, 168, 76, 0.04);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 130px;
        }

        /* ── FOOTER ── */
        footer {
            background: var(--black-soft);
            border-top: 1px solid var(--border-gold);
            padding: 3.5rem 5rem;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2.5rem;
            padding-bottom: 2.5rem;
            border-bottom: 1px solid var(--border-gold);
        }

        .footer-logo {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.9rem;
            font-weight: 300;
            letter-spacing: 10px;
            color: var(--gold);
            font-style: italic;
        }

        .footer-links {
            display: flex;
            gap: 2.2rem;
            list-style: none;
        }

        .footer-links a {
            font-size: 0.62rem;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--white-faint);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: var(--gold);
        }

        .footer-social {
            display: flex;
            gap: 0.8rem;
        }

        .social-btn {
            width: 38px;
            height: 38px;
            border: 1px solid var(--border-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white-faint);
            text-decoration: none;
            font-size: 0.68rem;
            transition: all 0.3s;
            cursor: pointer;
            background: none;
            font-family: 'Montserrat', sans-serif;
        }

        .social-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: rgba(201, 168, 76, 0.06);
        }

        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .footer-bottom p {
            font-size: 0.62rem;
            color: var(--white-faint);
            letter-spacing: 1px;
        }

        /* ── ANIMATIONS ── */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(28px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInSlow {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .fade-in {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.9s ease, transform 0.9s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ── GOLD STRIPE DIVIDER ── */
        .stripe-divider {
            height: 1px;
            background: linear-gradient(to right, transparent, var(--gold), transparent);
            opacity: 0.3;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 1024px) {
            nav {
                padding: 1.2rem 2rem;
            }

            .nav-links {
                display: none;
            }

            section {
                padding: 5rem 2rem;
            }

            .about {
                grid-template-columns: 1fr;
                gap: 4rem;
            }

            .rooms-grid {
                grid-template-columns: 1fr;
            }

            .room-card.featured {
                grid-column: span 1;
            }

            .amenities-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .testimonials-grid {
                grid-template-columns: 1fr;
            }

            .contact-inner {
                grid-template-columns: 1fr;
                gap: 3rem;
            }

            .gallery-grid {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: auto;
            }

            .gallery-item:first-child {
                grid-column: span 2;
                grid-row: span 1;
            }

            .booking-bar {
                flex-wrap: wrap;
                padding: 1rem 2rem;
            }

            .booking-field {
                flex: 0 0 50%;
                border-right: none;
                border-bottom: 1px solid var(--border-gold);
            }

            footer {
                padding: 2.5rem 2rem;
            }

            .footer-inner {
                flex-direction: column;
                gap: 2rem;
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <!-- NAV -->
    <nav>
        <a class="nav-logo" href="#">LUMIÈRE</a>
        <ul class="nav-links">
            <li><a href="#about">About</a></li>
            <li><a href="#rooms">Rooms</a></li>
            <li><a href="#amenities">Amenities</a></li>
            <li><a href="#gallery">Gallery</a></li>
            <li><a href="#contact">Contact</a></li>
        </ul>
        <button class="nav-btn">Reserve Now</button>
    </nav>

    <!-- HERO -->
    <section class="hero" id="home">
        <div class="hero-bg-lines"></div>
        <div class="hero-content">
            <div class="hero-ornament">Est. 1928</div>
            <h1>Where Luxury<br><em>Meets Eternity</em></h1>
            <p class="hero-sub">Cairo's Most Prestigious Address</p>
            <div class="hero-divider"></div>
            <div class="hero-actions">
                <button class="btn-primary"><span>Book Your Stay</span></button>
                <button class="btn-outline">Explore Rooms</button>
            </div>
        </div>
        <div class="hero-scroll">Scroll</div>
    </section>

    <!-- BOOKING BAR -->
    <div class="booking-bar">
        <div class="booking-field">
            <label>Check In</label>
            <input type="date" value="2026-05-15">
        </div>
        <div class="booking-field">
            <label>Check Out</label>
            <input type="date" value="2026-05-20">
        </div>
        <div class="booking-field">
            <label>Guests</label>
            <select>
                <option>1 Guest</option>
                <option selected>2 Guests</option>
                <option>3 Guests</option>
                <option>4 Guests</option>
            </select>
        </div>
        <div class="booking-field">
            <label>Room Type</label>
            <select>
                <option>Any Room</option>
                <option>Classic Room</option>
                <option>Deluxe Room</option>
                <option>Royal Suite</option>
            </select>
        </div>
        <button class="booking-submit">Check Availability</button>
    </div>

    <div class="stripe-divider"></div>

    <!-- ABOUT -->
    <section id="about">
        <div class="about fade-in">
            <div class="about-image">
                <div class="about-image-inner"></div>
                <div class="about-badge">
                    <div class="about-badge-num">95</div>
                    <div class="about-badge-text">Years of<br>Excellence</div>
                </div>
            </div>
            <div class="about-text">
                <div class="section-label">Our Story</div>
                <h2 class="section-title">A Legacy of<br><em>Timeless Elegance</em></h2>
                <p style="margin-top: 1.8rem;">Since 1928, LUMIÈRE has stood as Cairo's most distinguished address — a sanctuary where world leaders, artists, and visionaries have sought refuge from the ordinary. Our walls breathe history, our service whispers perfection.</p>
                <p>Every detail, from hand-woven tapestries to marble corridors lit by Murano chandeliers, speaks to our unwavering commitment to the art of hospitality.</p>
                <div class="about-stats">
                    <div>
                        <div class="stat-num">142</div>
                        <div class="stat-label">Luxury Suites</div>
                    </div>
                    <div>
                        <div class="stat-num">5★</div>
                        <div class="stat-label">Global Rating</div>
                    </div>
                    <div>
                        <div class="stat-num">38</div>
                        <div class="stat-label">Awards Won</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="stripe-divider"></div>

    <!-- ROOMS -->
    <section class="rooms-section" id="rooms">
        <div class="rooms-header fade-in">
            <div>
                <div class="section-label">Accommodations</div>
                <h2 class="section-title">Our <em>Finest Rooms</em></h2>
            </div>
            <a href="#" class="room-link">View All Rooms →</a>
        </div>
        <div class="rooms-grid fade-in">
            <div class="room-card featured">
                <div class="room-visual">
                    <div class="room-visual-bg suite"></div>
                    <div class="room-tag">Most Exclusive</div>
                </div>
                <div class="room-info">
                    <div class="room-name">The Royal Presidential Suite</div>
                    <div class="room-desc">An expansive 400 m² sanctuary with panoramic Nile views, a private butler, Jacuzzi terrace, and bespoke in-suite dining crafted by our Michelin-starred chef.</div>
                    <div class="room-footer">
                        <div class="room-price">
                            <div class="room-price-num">$1,850</div>
                            <div class="room-price-label">per night</div>
                        </div>
                        <a href="#" class="room-link">Reserve Suite →</a>
                    </div>
                </div>
            </div>
            <div class="room-card">
                <div class="room-visual">
                    <div class="room-visual-bg deluxe"></div>
                </div>
                <div class="room-info">
                    <div class="room-name">Deluxe River Room</div>
                    <div class="room-desc">180 m² of refined comfort with Nile-facing balcony and marble bathroom.</div>
                    <div class="room-footer">
                        <div class="room-price">
                            <div class="room-price-num">$640</div>
                            <div class="room-price-label">per night</div>
                        </div>
                        <a href="#" class="room-link">Book →</a>
                    </div>
                </div>
            </div>
            <div class="room-card">
                <div class="room-visual">
                    <div class="room-visual-bg classic"></div>
                </div>
                <div class="room-info">
                    <div class="room-name">Classic Garden Room</div>
                    <div class="room-desc">Elegant 90 m² room with garden views and heritage Art Deco furnishings.</div>
                    <div class="room-footer">
                        <div class="room-price">
                            <div class="room-price-num">$295</div>
                            <div class="room-price-label">per night</div>
                        </div>
                        <a href="#" class="room-link">Book →</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="stripe-divider"></div>

    <!-- AMENITIES -->
    <section id="amenities">
        <div class="fade-in" style="text-align:center; max-width: 600px; margin: 0 auto;">
            <div class="section-label" style="justify-content:center;">World-Class Facilities</div>
            <h2 class="section-title" style="text-align:center;">Every <em>Indulgence</em><br>Awaits You</h2>
        </div>
        <div class="amenities-grid fade-in">
            <div class="amenity">
                <div class="amenity-icon">✦</div>
                <div class="amenity-name">Spa & Wellness</div>
                <div class="amenity-desc">Ancient Egyptian rituals meet modern therapy in our award-winning 2,000 m² spa sanctuary.</div>
            </div>
            <div class="amenity">
                <div class="amenity-icon">◈</div>
                <div class="amenity-name">Fine Dining</div>
                <div class="amenity-desc">Four Michelin-starred restaurants offering Egyptian, French, Japanese, and Mediterranean cuisine.</div>
            </div>
            <div class="amenity">
                <div class="amenity-icon">⬡</div>
                <div class="amenity-name">Rooftop Pool</div>
                <div class="amenity-desc">Infinity pool overlooking the Nile with private cabanas and a full cocktail service.</div>
            </div>
            <div class="amenity">
                <div class="amenity-icon">◇</div>
                <div class="amenity-name">Private Events</div>
                <div class="amenity-desc">Six ballrooms and terrace venues for intimate gatherings and grand celebrations of up to 800.</div>
            </div>
        </div>
    </section>

    <!-- GALLERY -->
    <section id="gallery" style="padding: 0 5rem 7rem; background: var(--black-soft);">
        <div style="padding-top: 7rem;" class="fade-in">
            <div class="section-label">Visual Journey</div>
            <h2 class="section-title">A Glimpse of <em>Paradise</em></h2>
        </div>
        <div class="gallery-grid fade-in">
            <div class="gallery-item">
                <div class="gallery-bg g1"></div>
                <div class="gallery-overlay"></div>
                <div class="gallery-label">Grand Lobby</div>
            </div>
            <div class="gallery-item">
                <div class="gallery-bg g2"></div>
                <div class="gallery-overlay"></div>
                <div class="gallery-label">Nile View</div>
            </div>
            <div class="gallery-item">
                <div class="gallery-bg g3"></div>
                <div class="gallery-overlay"></div>
                <div class="gallery-label">Royal Spa</div>
            </div>
            <div class="gallery-item">
                <div class="gallery-bg g4"></div>
                <div class="gallery-overlay"></div>
                <div class="gallery-label">Fine Dining</div>
            </div>
            <div class="gallery-item">
                <div class="gallery-bg g5"></div>
                <div class="gallery-overlay"></div>
                <div class="gallery-label">Rooftop</div>
            </div>
        </div>
    </section>

    <div class="stripe-divider"></div>

    <!-- TESTIMONIALS -->
    <section class="testimonials-section" id="testimonials">
        <div style="text-align:center;" class="fade-in">
            <div class="section-label" style="justify-content:center;">Guest Voices</div>
            <h2 class="section-title" style="text-align:center;">Stories of <em>Unforgettable</em> Stays</h2>
        </div>
        <div class="testimonials-grid fade-in">
            <div class="testimonial">
                <div class="stars">★ ★ ★ ★ ★</div>
                <p class="testimonial-text">An experience beyond all expectations. The butler service, the views, the cuisine — LUMIÈRE redefined what luxury means to me.</p>
                <div class="testimonial-author">
                    <div class="author-avatar">SM</div>
                    <div>
                        <div class="author-name">Sophie Marchetti</div>
                        <div class="author-country">Milan, Italy</div>
                    </div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars">★ ★ ★ ★ ★</div>
                <p class="testimonial-text">We hosted our anniversary here. The team went above and beyond — rose petals, private dinner on the terrace under the stars. Perfection.</p>
                <div class="testimonial-author">
                    <div class="author-avatar">JA</div>
                    <div>
                        <div class="author-name">James & Amelia</div>
                        <div class="author-country">London, UK</div>
                    </div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars">★ ★ ★ ★ ★</div>
                <p class="testimonial-text">The Presidential Suite is a world of its own. Every detail, from the Egyptian cotton linens to the gold fixtures, speaks of unparalleled craftsmanship.</p>
                <div class="testimonial-author">
                    <div class="author-avatar">KT</div>
                    <div>
                        <div class="author-name">Khalid Al-Tamimi</div>
                        <div class="author-country">Riyadh, Saudi Arabia</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CONTACT -->
    <section id="contact">
        <div class="contact-inner fade-in">
            <div class="contact-info">
                <div class="section-label">Get In Touch</div>
                <h2 class="section-title">Begin Your <em>Journey</em></h2>
                <p style="margin-top: 1.8rem;">Our concierge team is available around the clock to craft your perfect stay. From airport transfers to private excursions, every wish is our command.</p>
                <div class="contact-detail">
                    <div class="contact-detail-label">Address</div>
                    <div class="contact-detail-value">1 Corniche El Nil, Cairo, Egypt 11511</div>
                </div>
                <div class="contact-detail">
                    <div class="contact-detail-label">Reservations</div>
                    <div class="contact-detail-value">+20 2 2795 7000</div>
                </div>
                <div class="contact-detail">
                    <div class="contact-detail-label">Email</div>
                    <div class="contact-detail-value">reservations@lumiere-cairo.com</div>
                </div>
            </div>
            <div class="contact-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" placeholder="Your first name">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" placeholder="Your last name">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea placeholder="Tell us about your ideal stay..."></textarea>
                </div>
                <button class="btn-primary" style="width: 100%;"><span>Send Enquiry</span></button>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="footer-inner">
            <div class="footer-logo">LUMIÈRE</div>
            <ul class="footer-links">
                <li><a href="#">Privacy</a></li>
                <li><a href="#">Terms</a></li>
                <li><a href="#">Careers</a></li>
                <li><a href="#">Press</a></li>
            </ul>
            <div class="footer-social">
                <button class="social-btn">in</button>
                <button class="social-btn">f</button>
                <button class="social-btn">✕</button>
                <button class="social-btn">ig</button>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 LUMIÈRE Hotel. All rights reserved.</p>
            <p style="color: var(--gold); letter-spacing: 3px; font-size: 0.58rem;">CAIRO · EXCELLENCE SINCE 1928</p>
        </div>
    </footer>

    <script>
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((e, i) => {
                if (e.isIntersecting) {
                    setTimeout(() => e.target.classList.add('visible'), i * 100);
                }
            });
        }, {
            threshold: 0.08
        });

        document.querySelectorAll('.fade-in').forEach(el => observer.observe(el));

        // Smooth scroll
        document.querySelectorAll('a[href^="#"], button').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const href = btn.getAttribute('href');
                if (href && href.startsWith('#') && href.length > 1) {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    if (target) target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });

        
        window.addEventListener('scroll', () => {
            const nav = document.querySelector('nav');
            if (window.scrollY > 80) {
                nav.style.padding = '0.9rem 5rem';
            } else {
                nav.style.padding = '1.4rem 5rem';
            }
        });
    </script>

</body>

</html>