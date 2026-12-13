import Avatar from './Avatar'
import { usePage } from '@inertiajs/react'

const links = [
  ['adminDashboard', 'admin.dashboard', 'fa-chart-simple', 'Statistics'],
  ['adminUsers', 'admin.users.index', 'fa-users-gear', 'Manage Users'],
  ['adminCategories', 'admin.categories.index', 'fa-layer-group', 'Categories'],
  ['adminSkills', 'admin.skills.index', 'fa-toolbox', 'Skills'],
  ['adminListings', 'admin.listings.index', 'fa-bullhorn', 'Skill Listings'],
  ['adminExchanges', 'admin.exchanges.index', 'fa-right-left', 'Exchanges'],
  ['adminPayments', 'admin.payments.index', 'fa-credit-card', 'Payments'],
  ['adminSessions', 'admin.sessions.index', 'fa-calendar-check', 'Sessions', 'pendingSessions'],
  ['adminReports', 'admin.reports.index', 'fa-flag', 'Reports', 'pendingReports'],
  ['adminCredits', 'admin.credits.index', 'fa-coins', 'Credit Requests', 'pendingCredits'],
  ['adminSettings', 'admin.settings.edit', 'fa-sliders', 'Platform Settings'],
]

export default function AdminSidebar({ open = false, onNavigate }) {
  const { props } = usePage()
  const { auth = {}, navigation = {}, urls = {}, currentRoute } = props
  const user = auth.user

  return (
    <aside className={`side${open ? ' o' : ''}`} aria-label="Admin navigation">
      <div className="side-user">
        <Avatar user={user} />
        <div className="truncate"><b className="truncate">{user?.name}</b><span className="xs mu">Administrator</span></div>
      </div>
      <h5>Administration</h5>
      {links.map(([urlKey, routeName, icon, label, countKey]) => {
        const active = currentRoute === routeName
          || (routeName === 'admin.exchanges.index' && currentRoute === 'admin.exchanges.show')
          || (routeName === 'admin.payments.index' && currentRoute === 'admin.payments.show')
          || (routeName === 'admin.sessions.index' && currentRoute === 'admin.sessions.show')
        const count = countKey ? navigation[countKey] : 0

        return (
          <a key={urlKey} href={urls[urlKey]} className={active ? 'on' : undefined} aria-current={active ? 'page' : undefined} onClick={onNavigate}>
            <i className={`fa-solid ${icon}`} />{label}
            {count > 0 && <span className="count">{count}</span>}
          </a>
        )
      })}
      <h5>Account</h5>
      <a href={urls.notifications} className={currentRoute === 'notifications.index' ? 'on' : undefined} onClick={onNavigate}>
        <i className="fa-solid fa-bell" />Notifications
      </a>
      <a href={urls.settings} className={currentRoute === 'settings.edit' ? 'on' : undefined} onClick={onNavigate}>
        <i className="fa-solid fa-gear" />Account Settings
      </a>
      <a href={urls.home} onClick={onNavigate}><i className="fa-solid fa-arrow-up-right-from-square" />View public site</a>
    </aside>
  )
}
