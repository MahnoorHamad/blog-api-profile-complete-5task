# Blog API with Profile Management (PHP)

This project extends the Blog API to support **user profile management**, **password updates**, and **soft delete accounts** with JWT authentication and role-based access.

## 🚀 Features

- User registration & login with JWT
- Profile management (view & update)
- Password update with validation & hashing
- Soft delete accounts (mark inactive instead of permanent deletion)
- Role-based access (Admin, Editor, Viewer)
- Restore soft-deleted accounts (Admin only)
- Action logging for auditing
- Example frontend demo page

## ⚙️ Setup Instructions

1. **Clone or extract project** into your server root (e.g., `C:/xampp/htdocs/blog-api-profile`).
2. Create a new MySQL database (e.g., `blog_api_profile`).
3. Import the schema and seed data:
   ```sh
   mysql -u root -p blog_api_profile < sql/schema.sql
   mysql -u root -p blog_api_profile < sql/seed.sql
   ```
4. Edit `config/config.php` with your database credentials and a strong `JWT_SECRET`.
5. Start Apache/MySQL from XAMPP.
6. Access API via:
   ```
   http://localhost/blog-api-profile/public
   ```

## 📌 API Endpoints

### Auth & Users
- `POST /users/register` → Register new user
- `POST /users/login` → Login and get JWT

### Profile Management
- `GET /profile` → Get logged-in user profile
- `PUT /profile` → Update profile details (name, email)
- `PUT /profile/password` → Update password (requires current password)
- `DELETE /profile` → Soft delete account

### Admin
- `PUT /admin/users/{id}` → Restore soft-deleted user (Admin only)

### Posts
- `GET /posts` → Public posts (accessible to everyone)

## 🧪 Sample Requests & Responses

### Register
**Request**
```http
POST /users/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "role": "editor"
}
```
**Response**
```json
{
  "status": "success",
  "message": "User registered",
  "data": {
    "id": 5,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "editor"
  }
}
```

### Login
**Request**
```http
POST /users/login
Content-Type: application/json

{
  "email": "admin@example.com",
  "password": "password123"
}
```
**Response**
```json
{
  "status": "success",
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1..."
}
```

### Get Profile
**Request**
```http
GET /profile
Authorization: Bearer <token>
```
**Response**
```json
{
  "status": "success",
  "data": {
    "id": 1,
    "name": "Admin",
    "email": "admin@example.com",
    "role": "admin"
  }
}
```

### Update Profile
**Request**
```http
PUT /profile
Content-Type: application/json
Authorization: Bearer <token>

{
  "name": "Admin Updated",
  "email": "admin.new@example.com"
}
```
**Response**
```json
{
  "status": "success",
  "message": "Profile updated"
}
```

### Change Password
**Request**
```http
PUT /profile/password
Content-Type: application/json
Authorization: Bearer <token>

{
  "current_password": "password123",
  "new_password": "newstrongpassword"
}
```
**Response**
```json
{
  "status": "success",
  "message": "Password updated"
}
```

### Soft Delete Profile
**Request**
```http
DELETE /profile
Authorization: Bearer <token>
```
**Response**
```json
{
  "status": "success",
  "message": "Account deactivated"
}
```

### Admin Restore User
**Request**
```http
PUT /admin/users/3
Authorization: Bearer <token>
```
**Response**
```json
{
  "status": "success",
  "message": "User restored"
}
```

## 📂 Postman Collection

Import the provided collection:
```
postman/Blog Profile.postman_collection.json
```

This includes sample requests for registration, login, profile update, password change, and soft delete.

---
✨ Developed with PHP & MySQL
