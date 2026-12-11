// src/data/mockPromotions.js

/**
 * This file contains mock data for a 6-table promotion system.
 * The tables are designed to work together to create a full lifecycle for promotions,
 * from templates and live campaigns to progress tracking and claim history.
 *
 * The relationships are:
 * - `voucherTemplates` are used to create `vouchers`.
 * - `rewardTriggers` automatically award `vouchers` when conditions are met.
 * - `userProgressTrackers` summarize progress towards completing a `rewardTrigger`.
 * - `progressContributionLogs` provide a detailed audit trail for each tracker.
 * - `voucherClaims` create an immutable history of every voucher a user receives.
 */

// --- TABLE 1: voucher_templates ---
// Blueprints for creating vouchers quickly. No stock or live dates.
export const voucherTemplates = [
  {
    id: 1,
    template_name: 'Standard RM10 Off',
    claim_type: 'Free Claim',
    points_required: null,
    description: 'A standard RM10 discount on any charging session over RM20.',
    terms_and_conditions: 'Valid for one-time use. Cannot be combined with other offers.',
    discount_type: 'Fixed',
    discount_value: 10.0,
    min_spend: 20.0,
    discount_cap: null,
    user_max_claim: 1,
    eligible_tier: 'Silver,Gold',
    eligible_plan: null,
  },
  {
    id: 2,
    template_name: 'Welcome Gift - 15% Off',
    claim_type: 'Free Claim',
    points_required: null,
    description: 'A special welcome gift for our new members.',
    terms_and_conditions: 'Must be claimed within 7 days of registration.',
    discount_type: 'Percentage',
    discount_value: 15,
    min_spend: 0,
    discount_cap: 8.0,
    user_max_claim: 1,
    eligible_tier: null,
    eligible_plan: null,
  },
  {
    id: 3, // New template for point-based redemption
    template_name: 'Points Redemption - RM20',
    claim_type: 'By Points',
    points_required: 1000,
    description: 'Redeem 1000 points for a generous RM20 discount.',
    terms_and_conditions: 'Points will be deducted from your account upon claim.',
    discount_type: 'Fixed',
    discount_value: 20.0,
    min_spend: 30.0,
    discount_cap: null,
    user_max_claim: 10,
    eligible_tier: null,
    eligible_plan: null,
  },
]

// --- TABLE 2: vouchers ---
// Live, claimable vouchers with specific campaign details.
export const vouchers = [
  {
    id: 101, // Welcome voucher (from trigger)
    voucher_code: 'WELCOME2024',
    voucher_name: 'New Member Welcome Voucher',
    claim_type: 'Automatic',
    points_required: null,
    description: 'A special welcome gift for our new members.',
    terms_and_conditions: 'Must be claimed within 7 days of registration.',
    status: 'Active',
    discount_type: 'Percentage',
    discount_value: 15,
    min_spend: 0,
    discount_cap: 8.0,
    user_max_claim: 1,
    total_stock: 'unlimited',
    stock_left: null,
    eligible_tier: null,
    eligible_plan: null,
    member_id: null,
    start_date: '2024-01-01T00:00:00Z',
    end_date: '2024-12-31T23:59:59Z',
  },
  {
    id: 102, // Public sale voucher
    voucher_code: 'MIDYEARSALE',
    voucher_name: 'Mid-Year Sale RM10 Off',
    claim_type: 'Free Claim',
    points_required: null,
    description: 'A standard RM10 discount on any charging session over RM20.',
    terms_and_conditions: 'Valid for one-time use. Cannot be combined with other offers.',
    status: 'Active',
    discount_type: 'Fixed',
    discount_value: 10.0,
    min_spend: 20.0,
    discount_cap: null,
    user_max_claim: 1,
    total_stock: 1000,
    stock_left: 997, // Updated: 3 claims now exist for this voucher
    eligible_tier: 'Silver,Gold',
    eligible_plan: null,
    member_id: null,
    start_date: '2024-06-01T00:00:00Z',
    end_date: '2024-08-31T23:59:59Z',
  },
  {
    id: 103, // Targeted VIP voucher
    voucher_code: 'VIPALICE',
    voucher_name: 'VIP Customer Appreciation',
    claim_type: 'Free Claim',
    points_required: null,
    description: 'A special thank you for being a valued Gold member.',
    terms_and_conditions: 'No minimum spend required.',
    status: 'Active',
    discount_type: 'Fixed',
    discount_value: 20.0,
    min_spend: 0,
    discount_cap: null,
    user_max_claim: 1,
    total_stock: 1,
    stock_left: 0, // Claimed by Alice
    eligible_tier: 'Gold',
    eligible_plan: 'Annual',
    member_id: 'M0001',
    start_date: '2024-01-01T00:00:00Z',
    end_date: '2024-12-31T23:59:59Z',
  },
  {
    id: 104, // Referral reward voucher
    voucher_code: 'REFER5',
    voucher_name: 'Referral Bonus RM5',
    claim_type: 'Automatic',
    points_required: null,
    description: 'Thank you for growing our community!',
    terms_and_conditions: 'Awarded after 2 successful referrals.',
    status: 'Active',
    discount_type: 'Fixed',
    discount_value: 5.0,
    min_spend: 10.0,
    discount_cap: null,
    user_max_claim: 10,
    total_stock: 'unlimited',
    stock_left: null,
    eligible_tier: null,
    eligible_plan: null,
    member_id: null,
    start_date: '2024-01-01T00:00:00Z',
    end_date: '2024-12-31T23:59:59Z',
  },
  {
    id: 105,
    voucher_code: 'POINTS200',
    voucher_name: 'RM10 Points Reward',
    claim_type: 'By Points',
    points_required: 200,
    description: 'Redeem 200 points for an RM10 discount. A small reward for your loyalty!',
    terms_and_conditions: 'Points will be deducted from your account upon claim.',
    status: 'Active',
    discount_type: 'Fixed',
    discount_value: 10.0,
    min_spend: 15.0,
    discount_cap: null,
    user_max_claim: 5,
    total_stock: 'unlimited',
    stock_left: null,
    eligible_tier: null,
    eligible_plan: 'ALL',
    member_id: null,
    start_date: '2024-01-01T00:00:00Z',
    end_date: '2024-12-31T23:59:59Z',
  },
]

// --- TABLE 3: reward_triggers ---
// The "IF-THEN" rule engine.
export const programs = [
  {
    id: 1,
    program_name: 'New Member Welcome Gift',
    status: 'Active',
    condition_type: 'ON_REGISTRATION',
    sessions_required: null,
    users_required: null,
    reward_issued_to: 'TARGET_USER',
    reward_voucher_id: 101,
    created_at: '2024-01-01T00:00:00Z',
    updated_at: '2024-01-01T00:00:00Z',
  },
  {
    id: 2,
    program_name: 'Refer 2 Friends Reward',
    status: 'Active',
    condition_type: 'ON_X_REGISTRATIONS',
    sessions_required: null,
    users_required: 2,
    reward_issued_to: 'REFERRER',
    reward_voucher_id: 104,
    created_at: '2024-01-01T00:00:00Z',
    updated_at: '2024-01-01T00:00:00Z',
  },
  {
    // New Trigger for personal milestone
    id: 3,
    program_name: '3rd Charge Points Bonus',
    status: 'Active',
    condition_type: 'ON_X_CHARGES',
    sessions_required: 3,
    users_required: null,
    reward_issued_to: 'TARGET_USER',
    reward_voucher_id: 103,// This trigger rewards with points
    created_at: '2024-02-01T00:00:00Z',
    updated_at: '2024-02-01T00:00:00Z',
  },
  {
    id: 4,
    program_name: 'Q1 2024 Referral Drive (Ended)',
    status: 'Inactive', // This is the key part for testing filters
    condition_type: 'ON_X_REGISTRATIONS',
    sessions_required: null,
    users_required: 5,
    reward_issued_to: 'REFERRER',
    reward_voucher_id: 104, // Re-uses the referral bonus voucher
    created_at: '2024-01-05T00:00:00Z',
    updated_at: '2024-04-01T00:00:00Z',
  },
]

// --- TABLE 4: voucher_claims ---
// An immutable log of all claim transactions.
// src/data/mockPromotions.js

// --- TABLE 4: voucher_claims ---
// src/data/mockPromotions.js

// --- TABLE 4: voucher_claims ---
// An immutable log of all claim transactions with a full snapshot of voucher details.
export const voucherClaims = [
  {
    claim_id: 1,
    member_id: 'M0010',
    claim_date: '2024-08-01T12:00:00Z',
    used_date: null,
    expiry_date: '2024-08-08T12:00:00Z',
    status: 'CLAIMED',
    // --- Start of Snapshot Data (from voucher id: 101) ---
    claimed_voucher_id: 101,
    claimed_voucher_code: 'WELCOME2024',
    claimed_voucher_name: 'New Member Welcome Voucher',
    claimed_claim_type: 'Automatic',
    claimed_points_required: null,
    claimed_desc: 'A special welcome gift for our new members.',
    claimed_term_cond: 'Must be claimed within 7 days of registration.',
    claimed_disc_type: 'Percentage',
    claimed_disc_value: 15,
    claimed_min_spend: 0,
    claimed_disc_cap: 8.0,
    claimed_user_max_claim: 1,
    claimed_elig_tier: null,
    claimed_elig_plan: null,
    claimed_start_date: '2024-01-01T00:00:00Z',
    claimed_end_date: '2024-12-31T23:59:59Z',
  },
  {
    claim_id: 2,
    member_id: 'M0002',
    claim_date: '2024-07-10T09:00:00Z',
    used_date: '2024-07-11T20:00:00Z',
    expiry_date: '2024-08-31T23:59:59Z',
    status: 'USED',
    // --- Start of Snapshot Data (from voucher id: 102) ---
    claimed_voucher_id: 102,
    claimed_voucher_code: 'MIDYEARSALE',
    claimed_voucher_name: 'Mid-Year Sale RM10 Off',
    claimed_claim_type: 'Free Claim',
    claimed_points_required: null,
    claimed_desc: 'A standard RM10 discount on any charging session over RM20.',
    claimed_term_cond: 'Valid for one-time use. Cannot be combined with other offers.',
    claimed_disc_type: 'Fixed',
    claimed_disc_value: 10.0,
    claimed_min_spend: 20.0,
    claimed_disc_cap: null,
    claimed_user_max_claim: 1,
    claimed_elig_tier: 'Silver,Gold',
    claimed_elig_plan: null,
    claimed_start_date: '2024-06-01T00:00:00Z',
    claimed_end_date: '2024-08-31T23:59:59Z',
  },
  {
    claim_id: 3,
    member_id: 'M0001',
    claim_date: '2024-06-15T15:00:00Z',
    used_date: null,
    expiry_date: '2025-06-14T23:59:59Z',
    status: 'EXPIRED',
    // --- Start of Snapshot Data (from voucher id: 103) ---
    claimed_voucher_id: 103,
    claimed_voucher_code: 'VIPALICE',
    claimed_voucher_name: 'VIP Customer Appreciation',
    claimed_claim_type: 'Free Claim',
    claimed_points_required: null,
    claimed_desc: 'A special thank you for being a valued Gold member.',
    claimed_term_cond: 'No minimum spend required.',
    claimed_disc_type: 'Fixed',
    claimed_disc_value: 20.0,
    claimed_min_spend: 0,
    claimed_disc_cap: null,
    claimed_user_max_claim: 1,
    claimed_elig_tier: 'Gold',
    claimed_elig_plan: 'Annual',
    claimed_start_date: '2024-01-01T00:00:00Z',
    claimed_end_date: '2024-12-31T23:59:59Z',
  },
  {
    claim_id: 4,
    member_id: 'M0004',
    claim_date: '2024-08-02T14:00:00Z',
    used_date: null,
    expiry_date: '2024-09-01T14:00:00Z',
    status: 'CLAIMED',
    // --- Start of Snapshot Data (from voucher id: 104) ---
    claimed_voucher_id: 104,
    claimed_voucher_code: 'REFER5',
    claimed_voucher_name: 'Referral Bonus RM5',
    claimed_claim_type: 'Automatic',
    claimed_points_required: null,
    claimed_desc: 'Thank you for growing our community!',
    claimed_term_cond: 'Awarded after 2 successful referrals.',
    claimed_disc_type: 'Fixed',
    claimed_disc_value: 5.0,
    claimed_min_spend: 10.0,
    claimed_disc_cap: null,
    claimed_user_max_claim: 10,
    claimed_elig_tier: null,
    claimed_elig_plan: null,
    claimed_start_date: '2024-01-01T00:00:00Z',
    claimed_end_date: '2024-12-31T23:59:59Z',
  },
  {
    claim_id: 5,
    member_id: 'M0012',
    claim_date: '2024-08-02T14:00:00Z',
    used_date: null,
    expiry_date: '2024-08-09T14:00:00Z',
    status: 'CLAIMED',
    // --- Start of Snapshot Data (from voucher id: 101) ---
    claimed_voucher_id: 101,
    claimed_voucher_code: 'WELCOME2024',
    claimed_voucher_name: 'New Member Welcome Voucher',
    claimed_claim_type: 'Automatic',
    claimed_points_required: null,
    claimed_desc: 'A special welcome gift for our new members.',
    claimed_term_cond: 'Must be claimed within 7 days of registration.',
    claimed_disc_type: 'Percentage',
    claimed_disc_value: 15,
    claimed_min_spend: 0,
    claimed_disc_cap: 8.0,
    claimed_user_max_claim: 1,
    claimed_elig_tier: null,
    claimed_elig_plan: null,
    claimed_start_date: '2024-01-01T00:00:00Z',
    claimed_end_date: '2024-12-31T23:59:59Z',
  },
]

// --- TABLE 5: user_progress_trackers ---
// A summary of each user's progress towards a specific reward trigger.
export const userProgressTrackers = [
  {
    progress_id: 1, // Tom's referral tracker is now complete
    member_id: 'M0004',
    program_id: 2,
    progress_count: 2, // He has met the target
    target_count: 2,
    status: 'COMPLETED',
    created_at: '2024-08-01T12:00:00Z',
    updated_at: '2024-08-02T14:00:00Z', // Updated when he completed it
  },
  {
    // New tracker: Robert is working on his personal charging milestone
    progress_id: 2,
    member_id: 'M0002',
    program_id: 3, // The "3rd Charge Points Bonus" program
    progress_count: 1, // He has completed 1 charge so far
    target_count: 3,
    status: 'IN_PROGRESS',
    created_at: '2024-07-11T20:00:00Z',
    updated_at: '2024-07-11T20:00:00Z',
  },
]

// --- TABLE 6: progress_contribution_logs ---
// A detailed audit trail of every event that contributes to a progress tracker.
export const progressContributionLogs = [
  {
    // First contribution to Tom's progress (tracker #1)
    progress_contribution_logs_id: 1,
    user_progress_tracker_id: 1,
    event_timestamp: '2024-08-01T12:00:00Z',
    contribution_id: 'M0010', // New user Jane's ID
    contribution_type: 'User',
  },
  {
    // Second (and final) contribution to Tom's progress (tracker #1)
    progress_contribution_logs_id: 2,
    user_progress_tracker_id: 1,
    event_timestamp: '2024-08-02T14:00:00Z',
    contribution_id: 'M0012', // New user Bob's ID
    contribution_type: 'User',
  },
  {
    // First contribution to Robert's progress (tracker #2)
    progress_contribution_logs_id: 3,
    user_progress_tracker_id: 2,
    event_timestamp: '2024-07-11T20:00:00Z',
    contribution_id: 'CS_555', // A fictional Charging Session ID
    contribution_type: 'ChargingSession',
  },
]
