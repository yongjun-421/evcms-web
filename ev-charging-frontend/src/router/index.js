import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Admin Layout
import AdminLayout from '@/layouts/AdminLayout.vue'

// Auth Module
import AuthLayout from '@/layouts/AuthLayout.vue'
import LoginView from '@/views/Auth/LoginView.vue'
import ForgotPasswordView from '@/views/Auth/ForgotPasswordView.vue'
import ResetPasswordView from '@/views/Auth/ResetPasswordView.vue'
import SetupPasswordView from '@/views/Auth/SetupPasswordView.vue'

// Profile Module
import ProfileView from '@/views/Profile/ProfileView.vue'
import ChangePasswordView from '@/views/Profile/ChangePasswordView.vue'

// Promotion Module
import PromotionView from '@/views/Promotion/PromotionView.vue'

// Membership Module
import MembershipView from '@/views/Membership/MembershipView.vue'

// User Module
import UserTestView from '../views/User/UsersTestView.vue'
import UserView from '../views/User/UserView.vue'

// Dashboard
import DashboardView from '../views/Dashboard/DashboardContainer.vue'

// Reservatoin
import ReservationView from '../views/Reservation/ReservationView.vue'

// Station Module
import StationView from '../views/Station/StationsView.vue'
import LogMaintenanceView from '../views/Station/LogMaintenanceView.vue'

// Notification Module
import NotificationView from '../views/Notification/NotificationView.vue'

// Report Module
import ReportView from '../views/Report/ReportView.vue'

// Audit Logs Module
import AuditLogView from '../views/AuditLog/AuditLogView.vue'

// Chat Module
import ChatView from '../views/Chat/ChatView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      // ROOT PATH
      path: '/',
      redirect: '/admin/dashboard',
    },
    {
      // Guest routes (for users who are NOT logged in)
      path: '/auth',
      component: AuthLayout,
      meta: { requiresGuest: true }, // Mark these routes for guests
      children: [
        {
          path: 'login', // becomes /auth/login
          name: 'login',
          component: LoginView,
          meta: { title: 'Login' },
        },
        {
          path: 'forgot-password', // becomes /auth/forgot-password
          name: 'forgot-password',
          component: ForgotPasswordView,
          meta: { title: 'Forgot Password' },
        },
        {
          path: 'reset-password/:token', // /auth/reset-password/some-secret-token add the token later
          name: 'reset-password',
          component: ResetPasswordView,
          meta: { title: 'Reset Password', publicVerification: true },
        },
        {
          path: 'setup-password/:token',
          name: 'setup-password',
          component: SetupPasswordView,
          meta: { title: 'Setup Password', publicVerification: true },
        },
        {
          path: 'member-setup-password/:token',
          name: 'member-setup-password',
          component: () => import('@/views/Auth/MemberSetupPasswordView.vue'),
          meta: { title: 'Member Activation', publicVerification: true },
        },
        {
          path: 'member-activation-success',
          name: 'member-activation-success',
          component: () => import('@/views/Auth/MemberActivationSuccess.vue'),
          meta: { title: 'Activation Success', publicVerification: true },
        },
        {
          path: 'verify-new-email/:token',
          name: 'verify-new-email',
          component: () => import('@/views/Auth/VerifyNewEmailView.vue'),
          meta: {
            title: 'Verify New Email',
            publicVerification: true,
          },
        },
        {
          path: 'member-reset-password/:token', 
          name: 'member-reset-password',
          component: () => import('@/views/Auth/MemberResetPasswordView.vue'),
          meta: { title: 'Reset Password', publicVerification: true },
        },
        {
          path: 'member-reset-success',
          name: 'member-reset-success',
          component: () => import('@/views/Auth/MemberResetSuccess.vue'),
          meta: { title: 'Reset Successful', publicVerification: true },
        },
        {
          path: 'email-change-success',
          name: 'email-change-success',
          component: () => import('@/views/Auth/EmailChangeSuccess.vue'),
          meta: {
            title: 'Email Change Success',
            publicVerification: true,
          },
        },
        {
          path: 'email-change-failed',
          name: 'email-change-failed',
          component: () => import('@/views/Auth/EmailChangeFailed.vue'),
          meta: { title: 'Email Change Failed', publicVerification: true },
        },
      ],
    },
    {
      // Authenticated routes
      path: '/admin', // This is the base path for all admin pages
      component: AdminLayout, // All children will use this layout
      meta: { requiresAuth: true }, // Mark these routes as protected
      children: [
        {
          path: 'dashboard', // Full path: /admin/dashboard
          name: 'admin-dashboard',
          component: DashboardView,
          meta: { title: 'Dashboard' },
        },
        {
          path: 'profile', // Full path: /admin/change-password
          name: 'admin-profile',
          component: ProfileView,
          meta: { title: 'Profile' },
        },
        {
          path: 'change-password', // Full path: /admin/change-password
          name: 'admin-change-password',
          component: ChangePasswordView,
          meta: { title: 'Change Password' },
        },
        {
          path: 'membership', // Full path: /admin/membership
          name: 'admin-membership',
          component: MembershipView,
          meta: { title: 'Membership Management' },
        },
        {
          path: 'membership/add-tier', // Full path: /admin/membership/add-tier
          name: 'admin-add-tier',
          component: () => import('@/views/Membership/AddTierView.vue'),
          meta: { title: 'Add Membership Tier' },
        },
        {
          path: 'membership/edit-tier/:id', // Full path: /admin/membership/edit-tier/id
          name: 'admin-edit-tier',
          component: () => import('@/views/Membership/EditTierView.vue'),
          meta: { title: 'Edit Membership Tier' },
          props: true,
        },
        {
          path: 'membership/adjust-tier-ranges',
          name: 'admin-adjust-tier-ranges',
          component: () => import('@/views/Membership/AdjustTierRangesView.vue'),
          meta: { title: 'Adjust Tier Point Structure' },
        },
        {
          path: 'membership/add-plan', // Full path: /admin/membership/add-plan
          name: 'admin-add-plan',
          component: () => import('@/views/Membership/AddPlanView.vue'),
          meta: { title: 'Add Membership Tier' },
        },
        {
          path: 'membership/edit-plan/:id', // Full path: /admin/membership/edit-tier/id
          name: 'admin-edit-plan',
          component: () => import('@/views/Membership/EditPlanView.vue'),
          meta: { title: 'Edit Membership Plan' },
          props: true,
        },
        {
          path: 'membership/view-plan-history/:id',
          name: 'admin-view-plan-history',
          component: () => import('@/views/Membership/ViewPlanHistory.vue'),
          meta: { title: 'View Plan History' },
          props: true,
        },
        {
          path: 'promotion', // Full path: /admin/promotion
          name: 'admin-promotion',
          component: PromotionView,
          meta: { title: 'Promotion Management' },
        },
        {
          path: 'promotion/add-template', // Full path: /admin/promotion/add-template
          name: 'admin-add-template',
          component: () => import('@/views/Promotion/AddTemplateView.vue'),
          meta: { title: 'Add Voucher Template' },
        },
        {
          path: 'promotion/edit-template/:id', // Full path: /admin/promotion/edit-template/:id
          name: 'admin-edit-template',
          component: () => import('@/views/Promotion/EditTemplateView.vue'),
          meta: { title: 'Edit Voucher Template' },
          props: true, // This passes the ':id' part of the URL as a prop to the component
        },
        {
          path: 'promotion/add-voucher', // Full path: /admin/promotion/add-voucher
          name: 'admin-add-voucher',
          component: () => import('@/views/Promotion/AddVoucherView.vue'),
          meta: { title: 'Add Live Voucher' },
        },
        {
          path: 'promotion/edit-voucher/:id',
          name: 'admin-edit-voucher',
          component: () => import('@/views/Promotion/EditVoucherView.vue'),
          meta: { title: 'Edit Voucher' },
          props: true,
        },
        {
          path: 'promotion/add-program',
          name: 'admin-add-program',
          component: () => import('@/views/Promotion/AddProgramView.vue'),
          meta: { title: 'Add Program' },
        },
        {
          path: 'promotion/edit-program/:id',
          name: 'admin-edit-program',
          component: () => import('@/views/Promotion/EditProgramView.vue'),
          meta: { title: 'Edit Program' },
          props: true,
        },
        {
          path: 'promotion/view-claim/:id',
          name: 'admin-view-claim',
          component: () => import('@/views/Promotion/ViewClaimHistory.vue'),
          meta: { title: 'View Claim Record' },
          props: true,
        },
        {
          path: 'promotion/view-tracker/:id',
          name: 'admin-view-tracker',
          component: () => import('@/views/Promotion/ViewProgramTracker.vue'),
          meta: { title: 'View Program Tracker' },
          props: true,
        },
        {
          path: 'user', // Full path: /admin/user
          name: 'admin-user',
          component: UserView,
          meta: { title: 'User Management' },
        },
        {
          path: 'user/add-admin', // Full path: /admin/user/add-admin
          name: 'admin-add-admin',
          component: () => import('@/views/User/AddAdminView.vue'), // Lazy load the component
          meta: { title: 'Add Admin' },
        },
        {
          path: 'user/edit-admin/:id', // The :id makes this dynamic
          name: 'admin-edit-admin',
          component: () => import('@/views/User/EditAdminView.vue'),
          meta: { title: 'Edit Admin' },
          props: true, // This is a handy trick to pass the :id as a prop to the component
        },
        {
          path: 'user/add-member', // Full path: /admin/user/add-member
          name: 'admin-add-member',
          component: () => import('@/views/User/AddMemberView.vue'), // Lazy load the component
          meta: { title: 'Add Member' },
        },
        {
          path: 'user/edit-member/:id',
          name: 'admin-edit-member',
          component: () => import('@/views/User/EditMemberView.vue'), // For the future
          meta: { title: 'Edit Member' },
          props: true,
        },
        {
          path: 'user/view-member/:id',
          name: 'admin-view-member',
          component: () => import('@/views/User/ViewMemberView.vue'),
          meta: { title: 'View Member Details' },
          props: true,
        },
        {
          path: 'test-user', // Full path: /admin/test-user
          name: 'admin-test-user',
          component: UserTestView,
          meta: { title: 'Test User Management' },
        },
        {
          path: 'reservation', // Full path: /admin/reservation
          name: 'admin-reservation',
          component: ReservationView,
          meta: { title: 'Reservation Management' },
        },
        {
          path: 'reservation/cancel/:id', // Full path: /admin/reservation/cancel/:id
          name: 'admin-cancel-reservation',
          component: () => import('@/views/Reservation/CancelReservationPage.vue'),
          meta: { title: 'Cancel Reservation' },
        },
        {
          path: 'reservation/view/:id', // Full path: /admin/reservation/view/:id
          name: 'admin-view-reservation',
          component: () => import('@/views/Reservation/ViewReservationPage.vue'),
          meta: { title: 'View Reservation' },
        },
        {
          path: 'reservation/edit/:id', // Full path: /admin/reservation/edit/:id
          name: 'admin-edit-reservation',
          component: () => import('@/views/Reservation/EditReservationPage.vue'),
          meta: { title: 'Edit Reservation' },
        },
        {
          path: 'station',
          name: 'admin-station',
          component: StationView,
          meta: { title: 'Station Management' },
        },
        {
          path: 'station/view/:id',
          name: 'admin-view-station',
          component: () => import('@/views/Station/StationFormView.vue'),
          meta: { title: 'View Station' },
          props: true,
        },
        {
          path: 'station/maintenance',
          name: 'admin-log-maintenance',
          component: LogMaintenanceView,
          meta: { title: 'Log Maintenance' },
        },
        {
          path: 'station/maintenance-calendar',
          name: 'admin-maintenance-calendar',
          component: () => import('@/views/Station/MaintenanceCalendarView.vue'),
          meta: { title: 'Maintenance Calendar' },
        },
        {
          path: 'station/add',
          name: 'admin-add-station',
          component: () => import('@/views/Station/StationFormView.vue'),
          meta: { title: 'Add Station' },
        },
        {
          path: 'station/edit/:id',
          name: 'admin-edit-station',
          component: () => import('@/views/Station/StationFormView.vue'),
          meta: { title: 'Edit Station' },
          props: true,
        },
        {
          path: 'notification',
          name: 'admin-notification',
          component: NotificationView,
          meta: { title: 'Notification Management' },
        },
        {
          path: 'notification/add',
          name: 'admin-add-notification',
          component: () => import('@/views/Notification/NotificationFormView.vue'),
          meta: { title: 'Add Notification' },
        },
        {
          path: 'notification/edit/:id',
          name: 'admin-edit-notification',
          component: () => import('@/views/Notification/NotificationFormView.vue'),
          meta: { title: 'Edit Notification' },
          props: true,
        },
        {
          path: 'notification/:id/detail',
          name: 'admin-notification-detail',
          component: () => import('@/views/Notification/NotificationDetailView.vue'),
          meta: { title: 'Notification Details' },
          props: true,
        },
        {
          path: 'report',
          name: 'admin-report',
          component: ReportView,
          // Restrict Report & Analysis page to root admins only
          meta: { title: 'Report & Analysis', roles: ['root'] },
        },
        {
          path: 'audit-log',
          name: 'admin-audit-log',
          component: AuditLogView,
          meta: { title: 'Audit Logs', roles: ['root', 'super_admin'] },
        },
        {
          path: 'audit-log/view/:id',
          name: 'admin-audit-log-detail',
          component: () => import('@/views/AuditLog/AuditLogDetailView.vue'),
          meta: { title: 'Audit Log Details', roles: ['root', 'super_admin'] },
          props: true,
        },
        {
          path: 'chat',
          name: 'admin-chat',
          component: ChatView,
          meta: { title: 'Live Chat', roles: ['root', 'super_admin'] },
        },
        {
          path: 'vehicle-management',
          name: 'admin-vehicle-management',
          component: () => import('@/views/Vehicle/VehicleView.vue'),
          meta: { title: 'Vehicle Management' },
        },
        {
          path: 'vehicle-management/add-brand',
          name: 'admin-add-vehicle-brand',
          component: () => import('@/views/Vehicle/AddBrandView.vue'),
          meta: { title: 'Add Vehicle Brand' },
        },
        {
          path: 'vehicle-management/edit-brand/:id',
          name: 'admin-edit-vehicle-brand',
          component: () => import('@/views/Vehicle/EditBrandView.vue'),
          meta: { title: 'Edit Vehicle Brand' },
          props: true,
        },
        {
          path: 'vehicle-management/add-model',
          name: 'admin-add-vehicle-model',
          component: () => import('@/views/Vehicle/AddModelView.vue'),
          meta: { title: 'Add Vehicle Model' },
        },
        {
          path: 'vehicle-management/edit-model/:id',
          name: 'admin-edit-vehicle-model',
          component: () => import('@/views/Vehicle/EditModelView.vue'),
          meta: { title: 'Edit Vehicle Model' },
          props: true,
        },
      ],
    },
  ],
})

// Implement the global navigation guard.
router.beforeEach((to, from, next) => {
  // Get an instance of the auth store inside the guard.
  const authStore = useAuthStore()

  if (to.meta.publicVerification) {
    next()
    return
  }

  // Rule #1: If the route requires authentication and the user is not logged in...
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    // redirect the user to the login page.
    next({ name: 'login' })
  }

  // Rule #2: If the route is for guests and the user is already logged in...
  else if (to.meta.requiresGuest && authStore.isAuthenticated) {
    // redirect the user to the dashboard.
    next({ name: 'admin-dashboard' })
  }
  // Rule #3: Role-based access control using route meta.roles
  else if (to.meta.roles && authStore.admin && !to.meta.roles.includes(authStore.admin.role)) {
    // If user doesn't have required role, redirect to dashboard
    next({ name: 'admin-dashboard' })
  }
  // Rule #4: If none of the above conditions are met, allow the navigation.
  else {
    next()
  }
})

// Navigation guard to update the page title on every route change
router.afterEach((to) => {
  const baseTitle = 'EV Charger Management System'
  if (to.meta.title) {
    document.title = `${to.meta.title} | ${baseTitle}`
  } else {
    document.title = baseTitle
  }
})

export default router
