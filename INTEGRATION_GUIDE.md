# Customer Dashboard ↔ Console Integration Guide

## Overview
This integration connects the customer transfer system (`secured/`) with the admin console control (`console/`) for seamless transfer approval workflow.

## Integration Flow

### 1. Customer Initiates Transfer
**File:** `secured/en/process_transfer.php`
- Customer submits transfer from dashboard
- System checks if approval required based on:
  - Amount ≥ €10,000
  - New beneficiary (first time)
  - Daily volume > €25,000
- Creates transaction with appropriate status
- Generates transfer token if approval needed

### 2. Risk Assessment & Auto-Approval
**File:** `console/includes/transfer_integration.php`
- Low-risk transfers: Auto-approved and processed immediately
- High-risk transfers: Sent to admin queue with token
- Internal transfers: Credited immediately if auto-approved

### 3. Console Detection & Monitoring
**Files:** 
- `console/en/get_pending_approvals.php` - API endpoint
- `console/assets/js/transfer_monitor.js` - Real-time widget

- Console dashboard shows pending approvals in real-time
- Risk levels: High (red), Medium (yellow), Low (green)
- Auto-refresh every 30 seconds

### 4. Admin Approval Process
**File:** `console/en/transfer_tokens.php`
- Admins review pending transfers
- One-click approve/reject with reason
- Automatic balance updates on approval
- Audit trail maintained

## Key Features

### ✅ **Smart Risk Assessment**
- Automatic approval for trusted transfers
- Risk-based flagging system
- New beneficiary detection

### ✅ **Real-Time Monitoring**
- Live dashboard updates
- Pending count in browser title
- Priority-based sorting

### ✅ **Secure Processing**
- CSRF protection
- Input validation & sanitization
- Comprehensive audit logging

### ✅ **Seamless UX**
- Customers see immediate feedback
- Clear approval status messages
- No workflow interruption

## Database Tables Used

```sql
-- Main transaction record
transactions (transaction_id, user_id, amount, status, ...)

-- Transfer approval tokens
transfer_tokens (token, transaction_id, status, approved_by, ...)

-- Detailed transfer logs
transfer_logs (transfer_token, transaction_id, details, ...)

-- Customer accounts
accounts (account_number, user_id, balance, ...)
```

## Configuration

### Auto-Approval Thresholds
- **Amount:** < €10,000
- **Daily Volume:** < €25,000 total
- **Beneficiary:** Previously used

### Risk Levels
- **High:** ≥ €50,000, new beneficiary, suspicious patterns
- **Medium:** €10,000-€49,999, high daily volume
- **Low:** < €10,000, trusted beneficiary

## Usage

### For Customers
1. Submit transfer normally through dashboard
2. See immediate status (approved/pending)
3. Receive notification when processed

### For Admins
1. Monitor dashboard for pending approvals
2. Review transfer details and risk assessment
3. Approve/reject with one click
4. View audit trail and history

## Files Modified/Created

### Customer Side (`secured/`)
- ✅ `en/process_transfer.php` - Updated with integration logic

### Console Side (`console/`)
- ✅ `includes/transfer_integration.php` - Core integration class
- ✅ `en/get_pending_approvals.php` - API endpoint
- ✅ `en/transfer_tokens.php` - Updated approval interface
- ✅ `assets/js/transfer_monitor.js` - Real-time monitoring widget

### Security Enhancements
- ✅ All existing security fixes maintained
- ✅ Additional input validation
- ✅ Comprehensive audit logging

## Benefits

1. **Reduced Admin Workload** - Only high-risk transfers need approval
2. **Faster Processing** - Low-risk transfers processed instantly  
3. **Better Security** - Risk-based monitoring and flagging
4. **Improved UX** - Clear status and minimal delays
5. **Complete Audit Trail** - Full transaction history and approvals

The integration maintains the existing workflow complexity while adding intelligent automation and real-time monitoring capabilities.