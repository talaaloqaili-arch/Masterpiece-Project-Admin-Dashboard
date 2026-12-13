export default function Avatar({ user, size }) {
  const classes = ['av', size ? `av-${size}` : null].filter(Boolean).join(' ')

  return (
    <span className={classes} aria-hidden="true">
      {user?.photoUrl ? (
        <img src={user.photoUrl} alt="" loading="lazy" />
      ) : (
        user?.initials
      )}
    </span>
  )
}
