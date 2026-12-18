# Quiz App - Laravel Backend API

Complete REST API for the Quiz App with authentication, questions management, quiz attempts, subscriptions, and admin panel.

## 📋 Features

- ✅ **Authentication**: Email/Password, Google, Apple Sign-In
- ✅ **Role-Based Access**: User and Admin roles
- ✅ **Question Management**: CRUD operations, bulk upload, filtering
- ✅ **Quiz Modes**: Practice mode with instant feedback, Exam mode with timer
- ✅ **Subscriptions**: In-app purchase validation, restore purchases
- ✅ **Progress Tracking**: User statistics, weak/strong topics analysis
- ✅ **Push Notifications**: Firebase Cloud Messaging integration
- ✅ **Admin Panel APIs**: Full control over questions, users, statistics

## 🚀 Quick Setup

### Prerequisites
- PHP 8.1 or higher
- Composer
- MySQL or PostgreSQL
- (Optional) Redis for caching

### Installation Steps

1. **Install Dependencies**
```bash
cd backend
composer install
```

2. **Environment Configuration**
```bash
cp .env.example .env
php artisan key:generate
```

3. **Configure Database**
Edit `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quiz_app
DB_USERNAME=root
DB_PASSWORD=your_password
```

4. **Run Migrations & Seed Data**
```bash
php artisan migrate:fresh --seed
```

This will create:
- Admin user: `admin@quizapp.com` / `admin123`
- Test user: `user@quizapp.com` / `user123`
- Sample questions for Car and Motorcycle categories

5. **Start Development Server**
```bash
php artisan serve
```

API will be available at: `http://localhost:8000/api`

## 📚 API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/register` | Register new user | No |
| POST | `/login` | Login with email/password | No |
| POST | `/social-login` | Login with Google/Apple | No |
| POST | `/logout` | Logout current user | Yes |
| GET | `/profile` | Get user profile | Yes |

### Question Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| GET | `/questions/practice` | Get practice questions | Yes |
| GET | `/questions/exam` | Get exam questions | Yes |
| POST | `/questions/practice/submit` | Submit practice answer | Yes |
| GET | `/questions/topics` | Get available topics | Yes |

### Quiz Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/quiz/submit` | Submit quiz attempt | Yes |
| GET | `/quiz/history` | Get quiz history | Yes |
| GET | `/quiz/result/{id}` | Get detailed result | Yes |
| GET | `/quiz/progress` | Get user progress | Yes |

### Subscription Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/subscription/validate` | Validate purchase | Yes |
| GET | `/subscription/status` | Get subscription status | Yes |
| POST | `/subscription/restore` | Restore purchases | Yes |
| DELETE | `/subscription/{id}/cancel` | Cancel subscription | Yes |

### Admin Endpoints (Requires Admin Role)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/questions` | Get all questions |
| POST | `/admin/questions` | Create question |
| PUT | `/admin/questions/{id}` | Update question |
| DELETE | `/admin/questions/{id}` | Delete question |
| POST | `/admin/questions/bulk-upload` | Bulk upload questions |
| GET | `/admin/users` | Get all users |
| POST | `/admin/users/{id}/toggle-admin` | Toggle admin role |
| GET | `/admin/statistics` | Get dashboard statistics |

## 🔐 Authentication

All protected endpoints require Bearer token:

```bash
Authorization: Bearer {your_token_here}
```

### Example Login Request
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@quizapp.com",
    "password": "user123"
  }'
```

### Example Response
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 2,
      "name": "Test User",
      "email": "user@quizapp.com",
      "role": "user",
      "has_subscription": false
    },
    "token": "1|abcdef..."
  }
}
```

## 📝 Sample API Calls

### Get Practice Questions
```bash
curl -X GET "http://localhost:8000/api/questions/practice?category=car&limit=10" \
  -H "Authorization: Bearer {token}"
```

### Submit Quiz
```bash
curl -X POST http://localhost:8000/api/quiz/submit \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "category": "car",
    "mode": "exam",
    "started_at": "2024-01-01 10:00:00",
    "time_taken_seconds": 1200,
    "answers": [
      {
        "question_id": 1,
        "selected_answer": 0
      },
      {
        "question_id": 2,
        "selected_answer": 2
      }
    ]
  }'
```

### Bulk Upload Questions (Admin)
```bash
curl -X POST http://localhost:8000/api/admin/questions/bulk-upload \
  -H "Authorization: Bearer {admin_token}" \
  -H "Content-Type: application/json" \
  -d '{
    "questions": [
      {
        "question_text": "What does a red traffic light mean?",
        "options": ["Stop", "Slow down", "Proceed with caution", "Speed up"],
        "correct_answer": 0,
        "explanation": "A red light means you must come to a complete stop.",
        "category": "car",
        "is_free": true,
        "topic": "Traffic Signals",
        "difficulty": "easy"
      }
    ]
  }'
```

## 🗄️ Database Schema

### Users Table
- id, name, email, password, role (user/admin), provider, provider_id, avatar

### Questions Table
- id, question_text, options (JSON), correct_answer, explanation, category, is_free, topic, difficulty, image_url, is_active

### Subscriptions Table
- id, user_id, plan_type, platform, transaction_id, purchase_date, expiry_date, is_active, auto_renew

### Quiz Attempts Table
- id, user_id, category, mode, total_questions, correct_answers, score_percentage, is_passed, time_taken_seconds, answers (JSON)

### User Progress Table
- id, user_id, category, total_attempts, accuracy_percentage, current_streak, best_streak, weak_topics, strong_topics

## 🔧 Configuration

### Exam Settings
Edit `.env` to customize:
```env
DEFAULT_EXAM_QUESTIONS=20
DEFAULT_EXAM_TIME_MINUTES=30
DEFAULT_PASSING_PERCENTAGE=70
```

### Subscription Pricing
```env
SUBSCRIPTION_CAR_MONTHLY_PRICE=9.99
SUBSCRIPTION_CAR_YEARLY_PRICE=79.99
SUBSCRIPTION_MOTORCYCLE_MONTHLY_PRICE=9.99
SUBSCRIPTION_MOTORCYCLE_YEARLY_PRICE=79.99
```

## 🔥 Firebase Setup (Push Notifications)

1. Create Firebase project
2. Download `firebase-adminsdk.json`
3. Add to `.env`:
```env
FCM_SERVER_KEY=your_server_key
FCM_SENDER_ID=your_sender_id
```

## 📊 Admin Panel

First registered user becomes admin automatically (if `FIRST_USER_IS_ADMIN=true`).

Or manually promote user to admin:
```bash
php artisan tinker
User::find(1)->update(['role' => 'admin']);
```

## 🧪 Testing

Run tests:
```bash
php artisan test
```

## 🚀 Production Deployment

1. Set `APP_ENV=production` and `APP_DEBUG=false`
2. Run optimizations:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
3. Set up queue worker for jobs
4. Configure proper database credentials
5. Enable HTTPS/SSL

## 📱 Mobile App Integration

The Flutter app should use these base URLs:
- Development: `http://localhost:8000/api` or `http://your-ip:8000/api`
- Production: `https://your-domain.com/api`

## 🆘 Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify credentials in `.env`
- Create database: `CREATE DATABASE quiz_app;`

### Token Mismatch
- Clear cache: `php artisan config:clear`
- Regenerate key: `php artisan key:generate`

### CORS Issues
- Configure `config/cors.php`
- Add frontend URL to `SANCTUM_STATEFUL_DOMAINS`

## 📄 License

MIT License - Free to use and modify

---

**Ready to go!** 🎉

The backend is fully functional with all APIs ready for the Flutter app to consume.
