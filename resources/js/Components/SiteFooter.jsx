import { usePage } from '@inertiajs/react'

export default function SiteFooter() {
  const { props } = usePage()
  const { auth = {}, platform = {}, urls = {}, logoUrl, currentRoute } = props
  const onHome = currentRoute === 'home'
  const isAdmin = auth.user?.role === 'admin'

  return (
    <footer>
      <div className="fg">
        <div>
          <div className="logo footer-logo"><img className="logo-image" src={logoUrl} alt={platform.site_name || 'SkillBridge'} /></div>
          <p style={{ marginTop: 16, maxWidth: 340, lineHeight: 1.6 }}>
            A student skill-exchange community. Built on curiosity, powered by sharing.
          </p>
          <p className="xs" style={{ marginTop: 10 }}><i className="fa-solid fa-envelope" /> {platform.contact_email}</p>
        </div>
        <div>
          <h4>Explore</h4>
          <ul>
            <li><a href={onHome ? '#top' : urls.home}>Home</a></li>
            <li><a href={onHome ? '#explore' : urls.exploreSkills}>Explore Skills</a></li>
            <li><a href={onHome ? '#listings' : urls.listingsBrowse}>Browse Listings</a></li>
            <li><a href={urls.assistant}>AI Assistant</a></li>
            <li><a href={onHome ? '#about' : urls.about}>About Us</a></li>
            {!isAdmin && <li><button className="cookie-footer-settings" type="button" data-cookie-settings aria-controls="cookie-consent">Cookie settings</button></li>}
          </ul>
        </div>
        <div>
          <h4>Get Started</h4>
          <ul>
            {auth.user ? (
              <>
                <li><a href={isAdmin ? urls.adminDashboard : urls.dashboard}>Dashboard</a></li>
                <li><a href={urls.settings}>Account Settings</a></li>
              </>
            ) : (
              <>
                <li><a href={urls.login}>Login</a></li>
                <li><a href={urls.register}>Sign Up</a></li>
              </>
            )}
            <li><a href={`${urls.how}#faq`}>FAQ</a></li>
          </ul>
        </div>
      </div>
      <div className="fb">
        <span>© {new Date().getFullYear()} {platform.site_name || 'SkillBridge'}. Grow together.</span>
        <span>{platform.tagline}</span>
      </div>
    </footer>
  )
}
