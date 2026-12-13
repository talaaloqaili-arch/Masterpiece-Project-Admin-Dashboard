import { usePage } from '@inertiajs/react'
import { useState } from 'react'
import useTheme from '../hooks/useTheme'

export default function SiteHeader({ withSidebar = false, onToggleSidebar }) {
  const { props } = usePage()
  const { auth = {}, navigation = {}, platform = {}, urls = {}, csrfToken = '', currentRoute, logoUrl } = props
  const user = auth.user
  const [menuOpen, setMenuOpen] = useState(false)
  const { darkMode, toggleTheme } = useTheme()
  const isAdmin = user?.role === 'admin'
  const homeUrl = isAdmin ? urls.adminDashboard : urls.dashboard

  const navItems = [
    [urls.home, 'Home', currentRoute === 'home'],
    [urls.exploreSkills, 'Explore Skills', currentRoute === 'explore.skills'],
    [urls.listingsBrowse, 'Browse Listings', ['listings.browse', 'listings.show'].includes(currentRoute)],
    [urls.how, 'How It Works', currentRoute === 'how'],
    [urls.about, 'About Us', currentRoute === 'about'],
  ]

  return (
    <>
      {platform.announcement && (
        <div className="announcement" role="note"><i className="fa-solid fa-bullhorn" /> {platform.announcement}</div>
      )}
      <header>
        <div className="cluster" style={{ gap: 12 }}>
          {withSidebar && (
            <button className="b sm side-toggle" type="button" onClick={onToggleSidebar} aria-label="Open dashboard menu">
              <i className="fa-solid fa-bars-staggered" />
            </button>
          )}
          <a className="logo" href={urls.home}>
            <span className="logo-mark" aria-hidden="true"><img className="logo-image" src={logoUrl} alt="" /></span>
            <span className="logo-copy"><b>{platform.site_name || 'SkillBridge'}</b><small>Teach. Learn. Grow.</small></span>
          </a>
        </div>
        <nav id="nav" className={menuOpen ? 'o' : ''} aria-label="Main">
          <ul>
            {navItems.map(([href, label, active]) => (
              <li key={href}><a href={href} className={active ? 'on' : undefined} aria-current={active ? 'page' : undefined}>{label}</a></li>
            ))}
            {user ? (
              <li className="nav-auth"><a href={homeUrl}>My dashboard</a></li>
            ) : (
              <>
                <li className="nav-auth"><a href={urls.login}>Sign in</a></li>
                <li className="nav-auth"><a href={urls.register}>Create an account</a></li>
              </>
            )}
          </ul>
        </nav>
        <div className="nb" id="nb">
          <button
            className="b theme-toggle"
            type="button"
            onClick={toggleTheme}
            data-theme-toggle
            aria-label={darkMode ? 'Switch to light mode' : 'Switch to dark mode'}
            aria-pressed={darkMode}
            title={darkMode ? 'Switch to light mode' : 'Switch to dark mode'}
          >
            <i className={`fa-solid ${darkMode ? 'fa-sun' : 'fa-moon'}`} />
          </button>
          {user ? (
            <>
              <a className="b theme-toggle bell" href={urls.notifications} aria-label={`Notifications${navigation.unreadNotifications ? ` (${navigation.unreadNotifications} unread)` : ''}`} title="Notifications">
                <i className="fa-solid fa-bell" />
                {navigation.unreadNotifications > 0 && <span className="dot">{navigation.unreadNotifications > 9 ? '9+' : navigation.unreadNotifications}</span>}
              </a>
              <a className="b" href={homeUrl}>
                <i className={`fa-solid ${isAdmin ? 'fa-user-shield' : 'fa-user'}`} />
                {isAdmin ? 'Admin Panel' : user.name.split(' ')[0]}
              </a>
            </>
          ) : (
            <>
              <a className="b" href={urls.login}>Sign in</a>
              {currentRoute !== 'register' && <a className="b by" href={urls.register}>Sign Up</a>}
            </>
          )}
          {user && (
            <form method="POST" action={isAdmin ? urls.adminLogout : urls.logout} data-no-loading>
              <input type="hidden" name="_token" value={csrfToken} />
              <button className="b by" type="submit">Logout</button>
            </form>
          )}
        </div>
        <button id="mm" type="button" aria-label="Menu" aria-controls="nav" aria-expanded={menuOpen} onClick={() => setMenuOpen((open) => !open)}>
          <i className="fa-solid fa-bars" />
        </button>
      </header>
    </>
  )
}
