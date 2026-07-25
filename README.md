<div align="center">

![MedHelp Banner](images/banner.jpg)

# 🏥 MedHelp - Online Medicine Donation & Verification Platform

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Docker Supported](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)

*Connecting generous donors with verified NGOs to reduce medical waste and save lives.*

---

</div>

## 📌 Table of Contents

- [Overview](#-overview)
- [Key Features](#-key-features)
- [How It Works (Workflow)](#-how-it-works-workflow)
- [Screenshots & Visuals](#-screenshots--visuals)
- [Tech Stack & Architecture](#-tech-stack--architecture)
- [Installation & Setup](#-installation--setup)
  - [Option A: XAMPP / Local PHP Server](#option-a-xampp--local-php-server)
  - [Option B: Docker Setup](#option-b-docker-setup)
- [Database Schema](#-database-schema)
- [Project File Structure](#-project-file-structure)
- [Security Considerations](#-security-considerations)
- [Contributing](#-contributing)
- [License](#-license)

---

## 🌟 Overview

**MedHelp** is an innovative web-based medicine donation and distribution lifecycle management platform. Every year, thousands of dollars worth of unexpired, unused medications are thrown away while millions of people lack access to essential healthcare supplies.

MedHelp bridges this gap by enabling individuals to safely donate surplus unexpired medicines. Verified non-governmental organizations (NGOs) and healthcare administrators can review, collect, and distribute these supplies to vulnerable communities in need.

---

## ✨ Key Features

- 💊 **Easy Medicine Donation Portal**: Donors can submit details including medicine name, batch/type, quantity, expiry date, photo, and pickup location.
- 🖼️ **Image Verification Upload**: Built-in file upload validation to verify medicine packaging and condition.
- 📊 **Interactive Admin Dashboard**: Full admin panel to monitor donations, track statuses, and view real-time statistical breakdowns.
- ⏳ **Expiry Date Alert System**: Automated warnings highlighting medicines nearing their expiration date to ensure safety and quick distribution.
- 🏢 **NGO Allocation**: Direct assignment of collected medicines to verified regional NGOs.
- ⚡ **Dual Backend Support**: Native MySQL support with SQLite fallback scripts and Docker environment ready out-of-the-box.
- 📱 **Responsive UI**: Fully responsive UI crafted with HTML5, CSS3, and JavaScript.

---

## 🔄 How It Works (Workflow)

![MedHelp Workflow Diagram](images/workflow.jpg)

1. **Step 1: Donation Submission** — Donors fill out the medicine form with photos, quantity, expiry date, and address.
2. **Step 2: Verification** — Administrators verify medicine details, packaging condition, and validity.
3. **Step 3: NGO Assignment & Collection** — Verified donations are assigned to partner NGOs for physical pickup.
4. **Step 4: Safe Distribution** — NGO distributes medicines to patients in need while status is updated to `Distributed`.

---

## 🖼️ Screenshots & Visuals

### Donor Interface
![Donor Submission Interface](images/donor_ui.jpg)

### Admin Management Dashboard
![Admin Dashboard Overview](images/admin_ui.jpg)

---

## 🛠️ Tech Stack & Architecture

- **Frontend**: HTML5, Vanilla CSS3 (Custom Design System), JavaScript ES6+, Chart.js
- **Backend**: PHP 7.4+ (Clean Procedural & OOP Database Layer)
- **Database**: MySQL 5.7+ / MariaDB / SQLite3 (Alternative driver included)
- **Containerization**: Docker & Docker-Compose setup

---

## 🚀 Installation & Setup

### Option A: XAMPP / Local PHP Server

1. **Clone the Repository**:
   ```bash
   git clone https://github.com/Khushvant-Mahale/medhelp.git
   cd medhelp
   ```

2. **Configure Web Server**:
   Move/copy the project directory into your web server's root folder:
   - **XAMPP (Windows)**: `C:\xampp\htdocs\medhelp`
   - **LAMP (Linux)**: `/var/www/html/medhelp`
   - **MAMP (macOS)**: `/Applications/MAMP/htdocs/medhelp`

3. **Database Setup**:
   - Open phpMyAdmin or MySQL Terminal.
   - Create a database named `medhelp`:
     ```sql
     CREATE DATABASE medhelp;
     ```
   - Import `database.sql`:
     ```bash
     mysql -u root -p medhelp < database.sql
     ```

4. **Directory Permissions**:
   Ensure the `uploads` directory exists and has write permissions:
   ```bash
   mkdir -p uploads
   chmod 755 uploads/
   ```

5. **Update Database Credentials**:
   Edit `db_config.php` if required:
   ```php
   $host = 'localhost';
   $username = 'root';
   $password = '';
   $database = 'medhelp';
   ```

6. **Launch Application**:
   Open browser and navigate to `http://localhost/medhelp`

---

### Option B: Docker Setup

Run the application instantly using Docker Compose:

```bash
docker-compose up -d --build
```
Access the application at `http://localhost:8080`.

---

## 🗄️ Database Schema

MedHelp uses an optimized schema designed for auditability and status tracking:

| Table Name | Description | Key Fields |
|---|---|---|
| `donors` | Stores donor contact details | `id`, `full_name`, `email`, `phone`, `address` |
| `medicine_donations` | Core medicine records | `id`, `donor_id`, `medicine_name`, `quantity`, `expiry_date`, `image_path`, `status` |
| `ngos` | Registered partner NGOs | `id`, `ngo_name`, `contact_person`, `phone`, `email` |
| `donation_assignments` | NGO mapping | `id`, `donation_id`, `ngo_id`, `assigned_at` |

---

## 📁 Project File Structure

```
medhelp/
├── images/                  # Screenshots & graphics for documentation
│   ├── banner.jpg
│   ├── donor_ui.jpg
│   ├── admin_ui.jpg
│   └── workflow.jpg
├── uploads/                 # Uploaded medicine photo directory
├── admin.php                # Admin dashboard & management panel
├── db_config.php            # Database connection & core query helpers
├── database.sql             # MySQL schema & seed data
├── Dockerfile               # Docker build instructions
├── docker-compose.yml       # Multi-container orchestration
├── index.html               # Public donor interface & donation form
├── script.js                # Frontend interactions & API handlers
├── styles.css               # Modern custom stylesheet
├── submit_donation.php      # Endpoint handling donation POST requests
├── get_donations.php        # REST endpoint for donation list & metrics
├── update_status.php        # Endpoint for updating donation status
├── setup_database.php       # Automated PHP database installer
└── README.md                # Project documentation
```

---

## 🛡️ Security Considerations

- **Input Sanitization**: HTML special characters and SQL parameters are sanitized using prepared statements.
- **File Upload Validation**: Restricts uploads strictly to valid image formats (`jpg`, `jpeg`, `png`, `webp`) with max file size limits.
- **Expiry Validation**: Client and server-side checks prevent submission of already expired medicines.

---

## 🤝 Contributing

Contributions are welcome! If you'd like to improve MedHelp:
1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📜 License

Distributed under the **MIT License**. See `LICENSE` for more information.