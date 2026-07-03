# Note Mates – Collaborative Study Notes Platform  

[![PHP](https://img.shields.io/badge/PHP-7.2%2B-blue)](https://www.php.net/)  
[![MySQL](https://img.shields.io/badge/Database-MySQL%2FMariaDB-orange)](https://www.mysql.com/)  
[![OpenAI](https://img.shields.io/badge/AI-OpenAI%20GPT--3.5-00a67e)](https://openai.com/)  
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)  

**Note Mates** is a collaborative web application for students to **share, discover, and upvote study notes (PDFs)**.  
It goes beyond simple file sharing by offering **AI-powered practice questions**, interactive **Q&A discussions**, and a **community-driven rating system** to highlight the best study materials.  

---

## ✨ Features  

- 📂 **Upload & Share** PDF notes with the community  
- 🔑 **User Authentication** (register, login, logout)  
- 👍 **Voting System** – Upvote helpful notes  
- ⬇️ **Download Notes** directly from the platform  
- 🤖 **AI-Powered Quizzes** – Automatically generate practice questions from uploaded PDFs  
- 📝 **Answer & Review** practice questions to test knowledge  
- 💬 **Comments & Discussions** on notes  
- 🏆 **Leaderboards** showcasing top-reviewed and most-downloaded notes  

---

## 📂 Folder Structure  

```bash
├── public/       # Frontend (HTML, CSS, JS, assets)
├── api/          # Backend PHP endpoints (upload, list, comments, Q&A, auth)
├── config/       # Database + AI helper configuration
├── database/     # SQL schema and migration files
├── uploads/      # User-uploaded PDF files
├── vendor/       # Composer dependencies (e.g., PDF parser)
```

---

## ⚙️ Setup Instructions  

### 1. Requirements  
- PHP **7.2+**  
- MySQL / MariaDB  
- Composer  
- *(Optional)* [Poppler](https://poppler.freedesktop.org/) for improved PDF text extraction  

### 2. Install Dependencies  
```bash
composer install
```

### 3. Database Setup  
- Import `database/schema.sql` into your MySQL database.  
- Update **DB credentials** in `config/db.php`.  

### 4. Environment Variables  
Set your **OpenAI API key** for question generation:  
```bash
export OPENAI_API_KEY=your-key-here
```
Or configure it via your web server environment.  

### 5. Web Server  
- Serve the `public/` folder as your **web root**.  
- Ensure `uploads/` is **writable** by the web server.  

---

## 🚀 Usage  

1. Visit the app in your browser.  
2. Register/Login to start uploading notes.  
3. Browse, download, upvote, and comment on notes.  
4. Generate **AI-powered practice questions** for each note.  
5. Participate in discussions and climb the leaderboard.  

---

## 📑 PDF Text Extraction  

- Default: [`smalot/pdfparser`](https://github.com/smalot/pdfparser)  
- Fallback: Poppler’s `pdftotext` (if installed)  

---

## 🤖 AI Question Generation  

- Powered by **OpenAI GPT-3.5** via `config/aiHelper.php`  
- Requires a valid **OpenAI API key**  

---

## 📜 License  

- Source code: **MIT License**  
- PDF Parser: **LGPLv3**  

---

## 👨‍💻 Credits  

- Developed by **Indus University Students**  
- PDF parsing powered by **smalot/pdfparser**  
- AI question generation by **OpenAI**  

📬 For issues, feedback, or contributions – check the repository or contact the maintainers.  
