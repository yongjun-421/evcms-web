// src/data/mockMembership.js

// Data based on the "Membership Tier" design
export const tiers = [
  {
    id: 'T0001',
    tierName: 'Bronze',
    startPoint: 0,
    endPoint: 999,
    discount: '1%',
    description: 'Basic tier for all new members',
    status: 'Active',
    benefits: 'Benefit A | Benefit B', // Example of stored benefits
  },
  {
    id: 'T0002',
    tierName: 'Silver',
    startPoint: 1000,
    endPoint: 1999,
    discount: '3%',
    description: 'Rewarding frequent usage',
    status: 'Inactive',
    benefits: 'Benefit A | Benefit B | Benefit C',
  },
  {
    id: 'T0003',
    tierName: 'Gold',
    startPoint: 2000,
    endPoint: 999999,
    discount: '5%',
    description: 'Premium tier with top benefits',
    status: 'Inactive',
    benefits: 'Benefit A | Benefit B | Benefit C | Benefit D',
  },
]

// --- TABLE 2: tierHistory ---
export const tierHistory = [
  {
    recordId: 'TR001',
    memberId: 'M0001',
    tierId: 'T0001', // The foreign key to the original tier
    startDate: '2024-01-15',
    endDate: '2024-06-14',
    // --- Start of Snapshot Data ---
    tierName: 'Bronze',
    startPoint: 0,
    endPoint: 999,
    discount: '1%',
  },
  {
    recordId: 'TR002',
    memberId: 'M0002',
    tierId: 'T0001',
    startDate: '2023-10-01',
    endDate: '2024-03-31',
    // --- Start of Snapshot Data ---
    tierName: 'Bronze',
    startPoint: 0,
    endPoint: 999,
    discount: '1%',
  },
  {
    recordId: 'TR003',
    memberId: 'M0002',
    tierId: 'T0002',
    startDate: '2024-04-01',
    endDate: '2025-04-01',
    // --- Start of Snapshot Data ---
    tierName: 'Silver',
    startPoint: 1000,
    endPoint: 1999,
    discount: '3%',
  },
]


// Data based on the "Membership Plan" design
export const plans = [
  {
    id: 'P0001',
    planName: 'Monthly',
    durationName: '1M',
    durationDays: 30,
    pointRate: '1.2',
    extraDiscount: '1%',
    price: '50.00',
    description: 'Basic monthly access',
    status: 'Active',
    benefits: 'Monthly Benefit 1 | Monthly Benefit 2',
  },
  {
    id: 'P0002',
    planName: 'Quarterly',
    durationName: '3M',
    durationDays: 90,
    pointRate: '1.5',
    extraDiscount: '3%',
    price: '100.00',
    description: 'Save more for 3-month use',
    status: 'Inactive',
    benefits: 'Quarterly Benefit 1 | Quarterly Benefit 2',
  },
  {
    id: 'P0003',
    planName: 'Half-Year',
    durationName: '6M',
    durationDays: 180,
    pointRate: '1.5',
    extraDiscount: '5%',
    price: '200.00',
    description: 'Half-year plan with bonus',
    status: 'Inactive',
    benefits: 'Half-Year Benefit 1',
  },
  {
    id: 'P0004',
    planName: 'Annual',
    durationName: '1Y',
    durationDays: 365,
    pointRate: '1.5',
    extraDiscount: '5%',
    price: '400.00',
    description: 'Best value yearly plan',
    status: 'Active',
    benefits: 'Annual Benefit 1 | Annual Benefit 2 | Annual Benefit 3',
  },
]

// Data for the "Plan History" tab
export const planHistory = [
  {
    recordId: 'PR001',
    memberId: 'M0001',
    planId: 'P0001', // The ID of the original plan for reference
    startDate: '2024-06-15',
    endDate: '2024-07-14',
    // --- Start of Snapshot Data ---
    planName: 'Monthly',
    durationName: '1M',
    durationDays: 30,
    pointRate: '1.2',
    extraDiscount: '1%',
    price: '50.00',
  },
  {
    recordId: 'PR002',
    memberId: 'M0004',
    planId: 'P0004', // The ID of the original plan for reference
    startDate: '2024-01-10',
    endDate: '2025-01-09',
    // --- Start of Snapshot Data ---
    planName: 'Annual',
    durationName: '1Y',
    durationDays: 365,
    pointRate: '1.5',
    extraDiscount: '5%',
    price: '400.00',
  },
  {
    // Adding another record for demonstration
    recordId: 'PR003',
    memberId: 'M0002',
    planId: 'P0002', // The ID of the original plan for reference
    startDate: '2023-10-01',
    endDate: '2024-01-01',
    // --- Start of Snapshot Data ---
    planName: 'Quarterly',
    durationName: '3M',
    durationDays: 90,
    pointRate: '1.5',
    extraDiscount: '3%',
    price: '100.00',
  },
]
