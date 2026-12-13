import { usePage } from '@inertiajs/react'
import Avatar from './Avatar'

const groups = [
  ['Overview', [
    ['dashboard', 'dashboard', 'fa-gauge-high', 'Dashboard'],
    ['profile', 'profile.edit', 'fa-id-card', 'My Profile'],
  ]],
  ['My skills', [
    ['mySkills', 'my-skills.index', 'fa-toolbox', 'My Skills'],
    ['learningSkills', 'my-skills.learning', 'fa-graduation-cap', 'Want to Learn'],
    ['availability', 'availability.index', 'fa-clock', 'My Availability'],
    ['myListings', 'listings.mine', 'fa-bullhorn', 'My Skill Listings'],
  ]],
  ['Community', [
    ['students', 'students.index', 'fa-users', 'Explore Students'],
    ['matches', 'students.matches', 'fa-wand-magic-sparkles', 'AI Smart Matches'],
    ['exchangeRequests', 'exchanges.requests', 'fa-inbox', 'Exchange Requests', 'pendingExchanges'],
    ['activeExchanges', 'exchanges.active', 'fa-right-left', 'Active Exchanges'],
    ['sessions', 'sessions.index', 'fa-calendar-days', 'Exchange Sessions'],
    ['messages', 'messages.index', 'fa-comments', 'Messages', 'unreadMessages'],
    ['reviews', 'reviews.index', 'fa-star', 'Reviews'],
  ]],
  ['More', [
    ['notifications', 'notifications.index', 'fa-bell', 'Notifications', 'unreadNotifications'],
    ['roadmaps', 'roadmaps.index', 'fa-route', 'AI Learning Roadmaps'],
    ['settings', 'settings.edit', 'fa-gear', 'Account Settings'],
  ]],
]

export default function StudentSidebar({ open = false, onNavigate }) {
  const { props } = usePage()
  const { auth = {}, navigation = {}, urls = {}, currentRoute } = props
  const user = auth.user

  return (
    <aside className={`side${open ? ' o' : ''}`} aria-label="Dashboard navigation">
      <div className="side-user">
        <Avatar user={user} />
        <div className="truncate"><b className="truncate">{user?.name}</b><span className="xs mu">Student</span></div>
      </div>
      {groups.map(([group, items]) => (
        <section key={group}>
          <h5>{group}</h5>
          {items.map(([urlKey, routeName, icon, label, countKey]) => {
            const active = currentRoute === routeName
              || (routeName === 'listings.mine' && ['listings.create', 'listings.edit'].includes(currentRoute))
              || (routeName === 'students.index' && currentRoute === 'students.show')
              || (routeName === 'exchanges.active' && currentRoute === 'exchanges.show')
              || (routeName === 'roadmaps.index' && currentRoute === 'roadmaps.show')
            const count = countKey ? navigation[countKey] : 0

            return (
              <a key={urlKey} href={urls[urlKey]} className={active ? 'on' : undefined} aria-current={active ? 'page' : undefined} onClick={onNavigate}>
                <i className={`fa-solid ${icon}`} />{label}
                {count > 0 && <span className="count">{count}</span>}
              </a>
            )
          })}
        </section>
      ))}
      <button className="side-cookie-settings" type="button" data-cookie-settings aria-controls="cookie-consent">
        <i className="fa-solid fa-cookie-bite" aria-hidden="true" />Cookie settings
      </button>
    </aside>
  )
}
