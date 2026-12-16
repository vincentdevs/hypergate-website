/** Posts from the live Hypergate blog (hypergate.com/blog), with their real headlines. Each card links to the full
 * article there. `shape` is the Gatework icon drawn on the post's cover. */
import type { ShapeName } from '../lib/shapes';
export type Post = { title: string; href: string; source?: string; slug?: string; date: string; topic: 'Files' | 'Authenticator' | 'SDK' | 'Announcement'; shape: ShapeName };
const RAW: Post[] = [
  { title: 'Hypergate Files Joins Microsoft’s Intune Protected Apps List', href: 'https://hypergate.com/blog/intune-app-protection-policy-smb-file-shares/', date: '2026-11-26', topic: 'Announcement', shape: 'check' },
  { title: 'Maximise Security: The Importance of On-Premise File Sharing Solutions', href: 'https://hypergate.com/blog/maximise-scurity-the-importance-of-on-premise-file-sharing-solutions/', date: '2026-08-11', topic: 'Files', shape: 'lock' },
  { title: 'Cloud Kerberos Trust, Explained: What Microsoft Entra Kerberos Covers, and What It Leaves Out', href: 'https://hypergate.com/blog/cloud-kerberos-trust-explained/', date: '2026-07-22', topic: 'Authenticator', shape: 'cloud' },
  { title: 'Kerberos RC4 Is Gone: What Microsoft’s July 2026 Deadline Means for Mobile SSO', href: 'https://hypergate.com/blog/kerberos-rc4-removal-mobile-sso/', date: '2026-07-14', topic: 'Authenticator', shape: 'key' },
  { title: 'Acronis Cyber Files Is End-of-Life: A Migration Guide for Mobile Access to On-Prem File Servers', href: 'https://hypergate.com/blog/acronis-cyber-files-is-end-of-life-a-migration-guide-for-mobile-access-to-on-prem-file-servers/', date: '2026-06-26', topic: 'Files', shape: 'arrow' },
  { title: 'Disabling NTLM: What Microsoft’s Plan Means for Your Mobile Devices', href: 'https://hypergate.com/blog/disable-ntlm-mobile-devices/', date: '2026-06-25', topic: 'Authenticator', shape: 'cross' },
  { title: 'Moving Your Android App off NTLM: Kerberos SSO with the Hypergate SDK', href: 'https://hypergate.com/blog/android-kerberos-sso-ntlm-sdk/', date: '2026-05-13', topic: 'SDK', shape: 'code' },
  { title: 'Samsung MDM with Knox: What It Covers, and the SSO Gap It Leaves', href: 'https://hypergate.com/blog/samsung-mdm-knox-sso/', date: '2026-04-01', topic: 'Authenticator', shape: 'phone' },
  { title: 'Digital Sovereignty Starts with Authentication', href: 'https://hypergate.com/blog/digital-sovereignty-authentication/', date: '2026-01-14', topic: 'Authenticator', shape: 'shield' },
  { title: 'Navigating the Sunset: A Smarter Approach to Mobile File Access After Acronis Cyber Files', href: 'https://hypergate.com/blog/mobile-file-access-acronis-cyber-files/', date: '2025-12-17', topic: 'Files', shape: 'folder' },
  { title: 'Simplify Intune Migration with Hypergate Files for On-Prem Access', href: 'https://hypergate.com/blog/simplify-intune-migration-with-hypergate-files-for-on-prem-access/', date: '2025-07-03', topic: 'Announcement', shape: 'server' },
];

/** Each post now has its own page on this site; `source` keeps the live article's address. */
export const POSTS: Post[] = RAW.map((p) => { const slug = p.href.split('/').filter(Boolean).pop()!; return { ...p, slug, source: p.href, href: `/blog/${slug}/` }; });
