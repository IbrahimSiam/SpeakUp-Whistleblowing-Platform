# Analytics Service

Analytics and reporting service for the SpeakUp Whistleblowing Platform.

## Features

- Dashboard statistics
- Reports by category, status, priority
- Reports trend analysis (daily, weekly, monthly, yearly)
- Average resolution time tracking
- Team performance metrics
- Time-based analytics (hour of day, day of week)
- Response time statistics
- Monthly comparisons
- Comprehensive analytics aggregation

## API Endpoints

### Dashboard Statistics
```
GET /api/analytics/dashboard

Response:
{
  "success": true,
  "data": {
    "total_reports": 156,
    "pending_reports": 23,
    "in_progress_reports": 45,
    "resolved_reports": 70,
    "closed_reports": 18,
    "high_priority": 12,
    "critical_priority": 3,
    "reports_last_30_days": 42,
    "reports_last_7_days": 8
  }
}
```

### Reports by Category
```
GET /api/analytics/reports/by-category

Response:
{
  "success": true,
  "data": [
    {
      "category_name": "Fraud or Corruption",
      "count": 45,
      "percentage": 28.85
    },
    {
      "category_name": "Harassment",
      "count": 32,
      "percentage": 20.51
    }
  ]
}
```

### Reports by Status
```
GET /api/analytics/reports/by-status

Response:
{
  "success": true,
  "data": [
    {
      "status": "in_progress",
      "count": 45,
      "percentage": 28.85
    }
  ]
}
```

### Reports by Priority
```
GET /api/analytics/reports/by-priority

Response:
{
  "success": true,
  "data": [
    {
      "priority": "critical",
      "count": 3,
      "percentage": 1.92
    },
    {
      "priority": "high",
      "count": 12,
      "percentage": 7.69
    }
  ]
}
```

### Reports Trend
```
GET /api/analytics/reports/trend?period=month&limit=12

Query Parameters:
- period: day|week|month|year (default: month)
- limit: number of periods (default: 12)

Response:
{
  "success": true,
  "data": [
    {
      "period": "2025-01",
      "count": 42,
      "resolved_count": 28,
      "closed_count": 10
    }
  ]
}
```

### Resolution Time
```
GET /api/analytics/resolution-time

Response:
{
  "success": true,
  "data": {
    "avg_hours": 48.5,
    "avg_days": 2.02,
    "min_hours": 4.5,
    "max_hours": 168.3
  }
}
```

### Reports by Assigned User
```
GET /api/analytics/reports/by-user

Response:
{
  "success": true,
  "data": [
    {
      "assigned_to": 1,
      "total_reports": 25,
      "pending": 3,
      "in_progress": 12,
      "resolved": 10
    }
  ]
}
```

### Top Categories
```
GET /api/analytics/top-categories?limit=5

Response:
{
  "success": true,
  "data": [
    {
      "category_name": "Fraud or Corruption",
      "count": 45
    }
  ]
}
```

### Reports by Time of Day
```
GET /api/analytics/reports/by-time

Response:
{
  "success": true,
  "data": [
    {
      "hour": 9,
      "count": 15
    },
    {
      "hour": 14,
      "count": 22
    }
  ]
}
```

### Reports by Day of Week
```
GET /api/analytics/reports/by-day

Response:
{
  "success": true,
  "data": [
    {
      "day_name": "Monday",
      "day_number": 1,
      "count": 25
    }
  ]
}
```

### Response Time Statistics
```
GET /api/analytics/response-time

Response:
{
  "success": true,
  "data": {
    "total_reports": 156,
    "assigned_reports": 120,
    "avg_assignment_hours": 12.5,
    "assigned_within_24h": 95
  }
}
```

### Monthly Comparison
```
GET /api/analytics/monthly-comparison

Response:
{
  "success": true,
  "data": [
    {
      "month": "2025-01",
      "total": 42,
      "resolved": 28,
      "resolution_rate": 66.67
    }
  ]
}
```

### Performance Metrics
```
GET /api/analytics/performance

Response:
{
  "success": true,
  "data": {
    "total_reports": 156,
    "completed_reports": 88,
    "completion_rate": 56.41,
    "high_priority_reports": 15,
    "recent_reports": 42,
    "avg_resolution_days": 2.15
  }
}
```

### Comprehensive Analytics
```
GET /api/analytics/comprehensive

Response:
{
  "success": true,
  "data": {
    "dashboard": { ... },
    "by_category": [ ... ],
    "by_status": [ ... ],
    "by_priority": [ ... ],
    "trend": [ ... ],
    "resolution_time": { ... },
    "top_categories": [ ... ],
    "performance": { ... }
  }
}
```

### Health Check
```
GET /health

Response:
{
  "success": true,
  "service": "analytics-service",
  "status": "healthy",
  "timestamp": "2025-01-15 10:30:00"
}
```

## Environment Variables

```env
DB_HOST=postgres
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=SecurePassword123!ChangeThis
APP_DEBUG=false
```

## Database

Analytics service reads from the `report_db` database to generate statistics and insights.

## Security

- JWT authentication required for all API endpoints (except health check)
- Read-only operations on database
- CORS enabled for cross-origin requests
