// php -S localhost:8000 -t backend backend/api/index.php
// php -S localhost:8080 -t frontend



const API = [

  
  {

    endpoint: "POST /api/login",

    request: {
      "username": "cristian",    
      "password": "salinas123"   
    },

    response_200: {
      "message": "Login successful",
      "user": {
        "user_id": 1,
        "full_name": "System Administrator",
        "username": "cristian",
        "role": "admin",          
        "status": "active"
      }
    },

    response_401: { "error": "Invalid credentials" },
    response_403: { "error": "Account not active (status: pending)" }
  },

  {
    // Public farmer self-registration — creates user + farmer profile
    // New accounts are created with status='pending' and need admin approval
    // URL: POST http://localhost/copra_system/backend/api/register
    endpoint: "POST /api/register",

    request: {
      "full_name":      "Juan dela Cruz",         // required
      "username":       "juan",                   // required — must be unique
      "password":       "farmer123",              // required
      "contact_number": "09171234567",            // optional
      "address":        "Brgy. Sta. Cruz, ZC",    // optional
      "farm_location":  "Sitio Malinis, ZC"       // optional
    },

    response_201: {
      "message":   "Registration successful. Please wait for admin approval before logging in.",
      "user_id":   2,
      "farmer_id": 1,
      "status":    "pending"
    },

    response_409: { "error": "Username already taken" },
    response_400: { "error": "Missing field: username" }
  },


  {
    // Get all users (excludes soft-deleted)
    // URL: GET http://localhost/copra_system/backend/api/users
    endpoint: "GET /api/users",
    request: null,

    response_200: [
      { "user_id": 1, "full_name": "System Administrator", "username": "cristian", "role": "admin",  "status": "active" },
      { "user_id": 2, "full_name": "Juan dela Cruz",       "username": "juan",     "role": "farmer", "status": "active" },
      { "user_id": 3, "full_name": "Maria Santos",         "username": "maria",    "role": "farmer", "status": "active" }
    ]
  },

  {
    // Get a single user by ID
    // URL: GET http://localhost/copra_system/backend/api/users/2
    endpoint: "GET /api/users/:id",
    request: null,

    response_200: {
      "user_id": 2, "full_name": "Juan dela Cruz", "username": "juan",
      "role": "farmer", "status": "active"
    },
    response_404: { "error": "User not found" }
  },

  {
    // Add a new user — password is auto-hashed (bcrypt)
    // URL: POST http://localhost/copra_system/backend/api/users
    endpoint: "POST /api/users",

    request: {
      "full_name": "Juan dela Cruz",   // required
      "username":  "juan",             // required — must be unique
      "password":  "farmer123",        // required
      "role":      "farmer",           // optional — default 'farmer' | 'admin' | 'farmer'
      "status":    "active"            // optional — default 'active'
    },

    response_201: { "message": "User added successfully", "user_id": 2 },
    response_400: { "error": "Missing field: username" }
  },

  {
    // Update an existing user's name and/or status
    // URL: PUT http://localhost/copra_system/backend/api/users/2
    endpoint: "PUT /api/users/:id",

    request: {
      "full_name": "Juan D. Cruz",   // required
      "status":    "active"          // optional — 'active' | 'pending' | 'approved' | 'rejected'
    },

    response_200: { "message": "User updated successfully" },
    response_400: { "error": "Missing field: full_name" }
  },

  {
    // Soft delete — sets status='deleted', does NOT remove from DB
    // URL: DELETE http://localhost/copra_system/backend/api/users/2
    endpoint: "DELETE /api/users/:id",
    request: null,
    response_200: { "message": "User deleted successfully" }
  },

 
  {
    // Get all farmers with linked user info
    // URL: GET http://localhost/copra_system/backend/api/farmers
    endpoint: "GET /api/farmers",
    request: null,

    response_200: [
      {
        "farmer_id": 1, "user_id": 2, "full_name": "Juan dela Cruz",
        "contact_number": "09171234567",
        "address": "Brgy. Sta. Cruz, Zamboanga",
        "farm_location": "Sitio Malinis, Zamboanga"
      },
      {
        "farmer_id": 2, "user_id": 3, "full_name": "Maria Santos",
        "contact_number": "09182345678",
        "address": "Brgy. Putik, Zamboanga City",
        "farm_location": "Sitio Bagong Silang, ZC"
      }
    ]
  },

  {
    // Get a single farmer by farmer_id (includes username + status)
    // URL: GET http://localhost/copra_system/backend/api/farmers/1
    endpoint: "GET /api/farmers/:id",
    request: null,

    response_200: {
      "farmer_id": 1, "user_id": 2,
      "full_name": "Juan dela Cruz", "username": "juan",
      "contact_number": "09171234567",
      "address": "Brgy. Sta. Cruz, Zamboanga",
      "farm_location": "Sitio Malinis, Zamboanga",
      "status": "active"
    },
    response_404: { "error": "Farmer not found" }
  },

  {
    // Add a farmer profile — user must already exist (POST /api/users first)
    // For self-signup, use POST /api/register instead.
    // URL: POST http://localhost/copra_system/backend/api/farmers
    endpoint: "POST /api/farmers",

    request: {
      "user_id":        2,                          // required
      "contact_number": "09171234567",              // required
      "address":        "Brgy. Sta. Cruz, ZC",      // required
      "farm_location":  "Sitio Malinis, Zamboanga"  // required
    },

    response_201: { "message": "Farmer added successfully", "farmer_id": 1 },
    response_400: { "error": "Missing field: contact_number" }
  },

  {
    // Update a farmer's contact details (partial update — only sent fields change)
    // URL: PUT http://localhost/copra_system/backend/api/farmers/1
    endpoint: "PUT /api/farmers/:id",

    request: {
      "contact_number": "09999999999",          // optional
      "address":        "New Address, ZC",      // optional
      "farm_location":  "New Farm Location, ZC" // optional
    },

    response_200: { "message": "Farmer updated successfully" }
  },

  
  {
    // Get all copra transactions with farmer name + computed total
    // URL: GET http://localhost/copra_system/backend/api/transactions
    endpoint: "GET /api/transactions",
    request: null,

    response_200: [
      { "transaction_id": 1, "transaction_date": "2026-04-05", "farmer": "Juan dela Cruz",
        "weight_kg": "195.00", "price_per_kg": "28.50", "total": "5557.50" },
      { "transaction_id": 2, "transaction_date": "2026-04-08", "farmer": "Maria Santos",
        "weight_kg": "148.00", "price_per_kg": "28.50", "total": "4218.00" }
    ]
  },

  {
    // Record a new transaction — auto-creates a Pending payment row
    // URL: POST http://localhost/copra_system/backend/api/transactions
    endpoint: "POST /api/transactions",

    request: {
      "farmer_id":        1,            // required
      "schedule_id":      1,            // optional — link to delivery schedule
      "weight_kg":        195.00,       // required
      "price_per_kg":     28.50,        // required
      "transaction_date": "2026-04-05", // optional — defaults to today
      "recorded_by":      1             // optional — admin user_id
    },

    response_201: {
      "message": "Transaction recorded successfully",
      "transaction_id": 1
      // NOTE: a Pending payment is auto-created in the payments table
    },
    response_400: { "error": "Missing field: farmer_id" }
  },

  {
    // Permanently delete a transaction (cascades to its payment)
    // URL: DELETE http://localhost/copra_system/backend/api/transactions/1
    endpoint: "DELETE /api/transactions/:id",
    request: null,
    response_200: { "message": "Transaction deleted successfully" }
  },

  // ============================================================
  // DELIVERY SCHEDULES
  // ============================================================
  {
    // Get all delivery schedules with farmer name
    // URL: GET http://localhost/copra_system/backend/api/schedules
    endpoint: "GET /api/schedules",
    request: null,

    response_200: [
      { "schedule_id": 1, "farmer": "Juan dela Cruz", "delivery_date": "2026-04-05",
        "estimated_weight": "200.00", "status": "Completed", "remarks": "Morning delivery" },
      { "schedule_id": 2, "farmer": "Maria Santos",   "delivery_date": "2026-04-08",
        "estimated_weight": "150.00", "status": "Completed", "remarks": null },
      { "schedule_id": 3, "farmer": "Roberto Magsino","delivery_date": "2026-04-28",
        "estimated_weight": "250.00", "status": "Pending",   "remarks": "Large batch" }
    ]
  },

  {
    // Add a new delivery schedule
    // URL: POST http://localhost/copra_system/backend/api/schedules
    endpoint: "POST /api/schedules",

    request: {
      "farmer_id":        1,                    // required
      "delivery_date":    "2026-05-01",         // required — YYYY-MM-DD
      "estimated_weight": 250.00,               // required — kg
      "remarks":          "Afternoon delivery"  // optional
    },

    response_201: { "message": "Schedule added successfully", "schedule_id": 6 },
    response_400: { "error": "Missing field: delivery_date" }
  },

  {
    // Update delivery schedule status
    // URL: PUT http://localhost/copra_system/backend/api/schedules/3
    endpoint: "PUT /api/schedules/:id",

    request: {
      "status": "Approved"  // required — 'Pending' | 'Approved' | 'Rejected' | 'Completed'
    },

    response_200: { "message": "Schedule updated successfully" },
    response_400: { "error": "Missing field: status" }
  },

  {
    // Delete a delivery schedule permanently
    // URL: DELETE http://localhost/copra_system/backend/api/schedules/3
    endpoint: "DELETE /api/schedules/:id",
    request: null,
    response_200: { "message": "Schedule deleted successfully" }
  },

  // ============================================================
  // PAYMENTS
  // ============================================================
  {
    // Get all payments with farmer name + computed amount
    // URL: GET http://localhost/copra_system/backend/api/payments
    endpoint: "GET /api/payments",
    request: null,

    response_200: [
      { "payment_id": 1, "transaction_id": 1, "farmer": "Juan dela Cruz",
        "amount": "5557.50", "payment_status": "Paid",    "payment_date": "2026-04-06" },
      { "payment_id": 2, "transaction_id": 2, "farmer": "Maria Santos",
        "amount": "4218.00", "payment_status": "Pending", "payment_date": null }
    ]
  },

  {
    // Update payment status — setting to 'Paid' auto-stamps today's date
    // URL: PUT http://localhost/copra_system/backend/api/payments/2
    endpoint: "PUT /api/payments/:id",

    request: {
      "payment_status": "Paid"  // required — 'Pending' | 'Paid'
    },

    response_200: { "message": "Payment updated successfully" },
    response_400: { "error": "Missing field: payment_status" }
  },

  // ============================================================
  // BUYING PRICES
  // ============================================================
  {
    // Get all buying prices (latest first)
    // URL: GET http://localhost/copra_system/backend/api/prices
    endpoint: "GET /api/prices",
    request: null,

    response_200: [
      { "price_id": 3, "price_date": "2026-04-20", "price_per_kg": "30.00", "set_by": 1 },
      { "price_id": 2, "price_date": "2026-04-10", "price_per_kg": "29.00", "set_by": 1 },
      { "price_id": 1, "price_date": "2026-04-01", "price_per_kg": "28.50", "set_by": 1 }
    ]
  },

  {
    // Set a new copra buying price
    // URL: POST http://localhost/copra_system/backend/api/prices
    endpoint: "POST /api/prices",

    request: {
      "price_date":   "2026-05-01",  // required — YYYY-MM-DD
      "price_per_kg": 31.00,         // required — Philippine Peso (₱)
      "set_by":       1              // optional — admin user_id
    },

    response_201: { "message": "Price added successfully", "price_id": 4 },
    response_400: { "error": "Missing field: price_per_kg" }
  },

  // ============================================================
  // QUALITY CHECKS
  // ============================================================
  {
    // Get all quality check records
    // URL: GET http://localhost/copra_system/backend/api/quality
    endpoint: "GET /api/quality",
    request: null,

    response_200: [
      { "qc_id": 1, "transaction_id": 1, "moisture_pct": "12.50",
        "dryness": "Dry",        "quality_grade": "Grade A", "inspector_notes": "Excellent quality" },
      { "qc_id": 2, "transaction_id": 2, "moisture_pct": "15.00",
        "dryness": "Fairly Dry", "quality_grade": "Grade B", "inspector_notes": "Acceptable moisture level" }
    ]
  },

  {
    // Add a quality check result for a transaction
    // URL: POST http://localhost/copra_system/backend/api/quality
    endpoint: "POST /api/quality",

    request: {
      "transaction_id":  1,                  // required
      "moisture_pct":    12.50,              // optional — 0.00 to 100.00
      "dryness":         "Dry",              // optional — 'Dry' | 'Fairly Dry' | 'Wet'
      "quality_grade":   "Grade A",          // required — 'Grade A' | 'Grade B' | 'Grade C' | 'Rejected'
      "inspector_notes": "Excellent quality" // optional
    },

    response_201: { "message": "Quality check added successfully", "qc_id": 1 },
    response_400: { "error": "Missing field: quality_grade" }
  }

];
