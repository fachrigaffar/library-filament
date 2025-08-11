# Simple Dashboard Notification Cards System

## Overview

Saya telah membuat sistem notifikasi yang **sederhana dan bersih** untuk mahasiswa dengan menggunakan **2 card notifikasi** di dashboard. Sistem ini memberikan informasi yang jelas dengan action langsung untuk melihat detail buku.

## 🎯 **Dual Notification System**
- **Bell Notification** - Icon bell di header (samping sign out) dengan badge count
- **Dashboard Cards** - 2 widget card di dashboard dengan informasi detail
- **Action Langsung** - Tombol "Lihat Detail Buku" untuk akses cepat
- **Informasi Lengkap** - Bell untuk alert, card untuk detail
- **Interface Bersih** - Tidak ada popup, modal, atau elemen yang mengganggu

## Components Created

### 1. **OverdueBookNotification** (`app/Notifications/OverdueBookNotification.php`)
- **Database notifications**: Stores notifications in the database for in-app display
- **Email notifications**: Sends email reminders to students
- **Queued processing**: Uses Laravel's queue system for better performance
- **Rich data**: Includes book details, days overdue, and action links

### 2. **CheckOverdueBooks Console Command** (`app/Console/Commands/CheckOverdueBooks.php`)
- **Automatic detection**: Finds all overdue books
- **Status updates**: Updates borrowing status from 'borrowed' to 'overdue'
- **Notification sending**: Sends notifications to students
- **Duplicate prevention**: Prevents sending multiple notifications per day
- **Detailed reporting**: Shows table of overdue books and notification status

### 3. **Scheduled Tasks** (`app/Console/Kernel.php`)
- **Daily checks**: Runs twice daily (9 AM and 2 PM)
- **Automatic execution**: No manual intervention required
- **Background processing**: Doesn't block other operations

### 4. **Dual Notification System**

#### **A. Bell Notifications** (Header - Built-in Filament)
- **Header notification bell**: Icon bell di samping user menu/sign out
- **Notification dropdown**: Klik bell untuk melihat semua notifikasi
- **Unread count badge**: Badge merah dengan jumlah notifikasi belum dibaca
- **Mark as read**: Klik notifikasi untuk menandai sudah dibaca
- **Persistent storage**: Notifikasi tersimpan sampai di-dismiss manual

#### **B. Dashboard Cards** (Custom Widgets)
- **SimpleOverdueNotificationWidget**: Card merah untuk buku terlambat
- **SimpleDueSoonNotificationWidget**: Card kuning untuk buku akan jatuh tempo
- **Interactive buttons**: Button dengan hover effects dan shadow untuk "Lihat Detail Buku"
- **Rich information**: Judul buku, hari terlambat/sisa, dan ringkasan
- **Auto-hide**: Card hilang otomatis jika tidak ada buku yang perlu perhatian
- **Enhanced UX**: Button dengan animasi hover (lift effect) dan focus states

### 5. **Enhanced View System**
- **Updated notification URLs**: All links point to correct dashboard paths
- **Responsive design**: Works on all device sizes
- **Accessibility**: Proper ARIA labels and keyboard navigation

## How It Works

### Automatic Detection
1. **Scheduled Task**: Runs daily at 9 AM and 2 PM
2. **Query Overdue Books**: Finds all borrowings where `due_date < now()` and `status = 'borrowed'`
3. **Update Status**: Changes status from 'borrowed' to 'overdue'
4. **Send Notifications**: Sends both database and email notifications to students

### Student Frontend Experience
1. **Login**: Student logs into the dashboard
2. **Welcome Modal**: Sees comprehensive status overview with statistics
3. **Alert Banners**: Prominent alerts for overdue books (red, animated)
4. **Toast Notifications**: Slide-in notifications for recent alerts
5. **Notification Bell**: Persistent indicator with alert counts
6. **Detailed Widgets**: Comprehensive lists of all books and their status
7. **Interactive Actions**: Click to view details, dismiss notifications, mark as read
8. **Real-time Updates**: Widgets refresh automatically to show current status

### Manual Commands
```bash
# Check for overdue books (no notifications)
php artisan library:check-overdue

# Check and send notifications
php artisan library:check-overdue --send-notifications
```

## ⚡ **Cara Kerja Dual Notification System:**

### **Skenario: Student Login dengan Buku Terlambat**

1. **Student login** → Dashboard terbuka
2. **Bell notification** muncul di header dengan badge "2" (2 notifikasi)
3. **Dashboard cards** muncul otomatis:
   - Card merah: "Anda memiliki 2 buku yang terlambat dikembalikan"
   - Card kuning: "Anda memiliki 1 buku yang akan jatuh tempo"

### **Interaksi Student:**

**Opsi 1 - Via Bell Notification:**
- Klik bell di header → Dropdown muncul
- Lihat list notifikasi: "Laravel Guide is 5 days overdue"
- Klik notifikasi → Redirect ke detail borrowing

**Opsi 2 - Via Dashboard Card:**
- Lihat card merah di dashboard
- Baca ringkasan: "Laravel Guide - 5 hari terlambat"
- Klik "Lihat Detail Buku" → Redirect ke halaman borrowings

### **Keunggulan Dual System:**
- **Bell**: Selalu terlihat, bahkan saat browsing halaman lain
- **Cards**: Informasi detail langsung terlihat di dashboard
- **Redundancy**: Jika miss satu, masih ada yang lain
- **Flexibility**: Student bisa pilih cara akses yang disukai

## 🎨 **Frontend Notification Types**

### **1. Welcome Modal (On Login)**
- **Trigger**: First login of the session
- **Display**: Full-screen modal overlay with statistics
- **Content**: Complete status overview, unread notification count, quick stats
- **Actions**: View books, continue to dashboard
- **Auto-dismiss**: 15 seconds or user action

### **2. Alert Banners (High Priority)**
- **Trigger**: Overdue books, books due today/tomorrow
- **Display**: Large, prominent banners at top of dashboard
- **Styling**: Color-coded by urgency (red/yellow/blue)
- **Content**: Book details, days overdue, action buttons
- **Animation**: Pulsing animation for overdue books

### **3. Toast Notifications (Recent Alerts)**
- **Trigger**: New notifications in last 24 hours
- **Display**: Slide-in from right side of screen
- **Content**: Book title, days overdue, quick actions
- **Auto-dismiss**: 10 seconds with progress bar
- **Interactive**: Dismiss button, view details link

### **4. Notification Bell (Persistent Indicator)**
- **Trigger**: Any overdue or due soon books
- **Display**: Always visible widget with icon and counters
- **Animation**: Bouncing badge, pulsing ring for urgent alerts
- **Content**: Total alert count, status message
- **Quick Action**: Direct link to borrowings when alerts present

### **5. Detailed Widgets (Comprehensive Lists)**
- **Trigger**: Any books requiring attention
- **Display**: Organized sections for overdue and due soon
- **Content**: Complete book information, borrowing details
- **Actions**: View details, mark notifications as read
- **Styling**: Color-coded cards with clear visual hierarchy

### **6. Database Notifications (History)**
- **Trigger**: System-generated overdue notifications
- **Display**: Chronological list of all notifications
- **Content**: Full notification details with timestamps
- **Actions**: Mark as read (individual or bulk), view borrowing
- **Persistence**: Remains until manually dismissed

## Features

### For Students (Frontend Focus)
- **Multi-layered Alerts**: Welcome modal, banners, toasts, bell notifications
- **Visual Priority System**: Red for urgent, yellow for warning, blue for info
- **Animated Indicators**: Pulsing, bouncing, and sliding animations for attention
- **Detailed Information**: Book title, author, due date, days overdue, borrowing history
- **Interactive Elements**: Dismiss, mark as read, view details, quick actions
- **Real-time Updates**: Automatic refresh and live status updates
- **Session Awareness**: Welcome messages and status summaries on login
- **Persistent Indicators**: Notification bell always shows current alert count

### For Administrators
- **Comprehensive Reporting**: See all overdue books across all students
- **Notification Logs**: Track which notifications were sent when
- **Manual Triggers**: Run overdue checks manually when needed
- **Status Monitoring**: View borrowing status changes

### System Features
- **Duplicate Prevention**: Won't send multiple notifications per day for same book
- **Queue Support**: Notifications are queued for better performance
- **Error Handling**: Graceful handling of notification failures
- **Logging**: Comprehensive logging for troubleshooting

## Testing

The system includes comprehensive tests:
- **Notification Creation**: Tests notification data structure
- **Notification Sending**: Tests actual notification delivery
- **Console Command**: Tests overdue detection and status updates
- **Widget Functionality**: Tests dashboard widget behavior

## Usage Examples

### Running Manual Check
```bash
# Just check and report (no notifications)
php artisan library:check-overdue

# Check and send notifications
php artisan library:check-overdue --send-notifications
```

### Expected Output
```
Checking for overdue books...
Found 3 overdue book(s).
Updated 2 borrowing(s) status to overdue.

+------------------+------------------------+-------------------+-------------+---------------+
| Student          | Email                  | Book              | Due Date    | Days Overdue  |
+------------------+------------------------+-------------------+-------------+---------------+
| John Doe         | john@example.com       | Laravel Guide     | 05 Aug 2025 | 6             |
| Jane Smith       | jane@example.com       | PHP Basics        | 07 Aug 2025 | 4             |
| Bob Wilson       | bob@example.com        | Database Design   | 08 Aug 2025 | 3             |
+------------------+------------------------+-------------------+-------------+---------------+

Sending overdue notifications...
✓ Notification sent to John Doe for "Laravel Guide"
✓ Notification sent to Jane Smith for "PHP Basics"
- Notification already sent today to Bob Wilson for "Database Design"
Sent 2 notification(s).
```

## Configuration

### Email Settings
Make sure your `.env` file has proper mail configuration:
```env
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=library@yoursite.com
MAIL_FROM_NAME="Library System"
```

### Queue Configuration
For better performance, configure queues:
```env
QUEUE_CONNECTION=database
```

Then run the queue worker:
```bash
php artisan queue:work
```

## Benefits

1. **Proactive Communication**: Students are notified before penalties accrue
2. **Reduced Manual Work**: Automatic detection and notification
3. **Better User Experience**: Clear visual indicators and easy access to information
4. **Improved Return Rates**: Timely reminders encourage prompt returns
5. **Comprehensive Tracking**: Full audit trail of notifications and status changes

The system is now fully functional and ready to help students stay on top of their book returns!
