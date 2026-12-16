/** Industries. Every statement here comes from hypergate.com as it stands today: the home page (customers in
 *  government, banking, insurance), the Authenticator and Data Sovereignty pages, and the published success
 *  stories with York Regional Police and Jefferies. Nothing is added. */
import type { IconName } from '../components/IconTile.astro';
import type { ShapeName } from '../lib/shapes';

export interface Industry {
  slug: string; icon: IconName; name: string; short: string; shape: ShapeName; tone: 'night' | 'mint';
  title: string; lead: string; card: string; answer?: string[];
  needs: { title: string; text: string }[];
  points: { icon: IconName; title: string; text: string }[];
  logos: string[];
  story?: { quote?: string; by?: string; facts: string[]; href: string; link: string };
}

export const INDUSTRIES: Industry[] = [
  {
    slug: 'government', answer: ['Hypergate gives ministries, agencies and public bodies single sign-on and file access on managed phones, on their own infrastructure.', 'It talks directly to existing domain controllers, with no new servers, no middleware and no cloud broker.', 'Multi-forest and air-gapped networks are supported, and it rolls out through EMMs such as Intune or BlackBerry.'], icon: 'building', name: 'Government and public sector', short: 'Government', shape: 'shield', tone: 'night',
    title: 'Mobile sign-in for government,|<em>on your own infrastructure</em>',
    lead: 'Hypergate is built for on-premise and hybrid setups, so ministries and agencies keep full control of identity and data.',
    card: 'On-premise sovereignty for ministries, agencies and public bodies.',
    needs: [
      { title: 'Control stays in house', text: 'Public bodies want to regain control of their infrastructure and still give staff secure access on the phone.' },
      { title: 'No new moving parts', text: 'Every new server or cloud broker is one more thing to approve, run and audit.' },
    ],
    points: [
      { icon: 'server', title: 'Your own domain controllers', text: 'Hypergate talks to your existing domain controllers directly. No new servers, no middleware.' },
      { icon: 'offline', title: 'Air-gapped networks', text: 'Multiple forests and air-gapped setups are supported.' },
      { icon: 'folder', title: 'File shares on the phone', text: 'Hypergate Files opens on-premise shares with no backend changes.' },
      { icon: 'settings', title: 'Any major EMM', text: 'Rolled out and configured through the EMM you already run, such as Intune or BlackBerry.' },
    ],
    logos: ['Bayerische Staatskanzlei', 'European Court of Auditors', 'United States Postal Service'],
  },
  {
    slug: 'police', answer: ['Hypergate gives sworn officers and civilian staff single sign-on to every work app on their Android phones.', 'York Regional Police uses Hypergate and reports greatly reduced support thanks to single sign-on.', 'It signs in with Kerberos against the force’s own Active Directory and integrates with its MobileIron MDM.'], icon: 'shield', name: 'Police and public safety', short: 'Police', shape: 'phone', tone: 'night',
    title: 'Officers sign in once,|<em>and get to work</em>',
    lead: 'Sworn officers and civilian staff use Android phones every day. Hypergate gives them single sign-on to every work app.',
    card: 'Single sign-on for officers and civilian staff on Android.',
    needs: [
      { title: 'A highly mobile workforce', text: 'Officers and civilian members need work apps on the phone, secure but still easy to use.' },
      { title: 'Kerberos on Android', text: 'Android Enterprise does not support Kerberos natively, so single sign-on with a local Active Directory was not possible.' },
    ],
    points: [
      { icon: 'key', title: 'Single sign-on for every work app', text: 'Hypergate Authenticator enables single sign-on for all work related applications.' },
      { icon: 'shield', title: 'Kerberos security', text: 'Operational security through Kerberos, against your own Active Directory.' },
      { icon: 'settings', title: 'Fits your MDM', text: 'Easy to install and configure in the MDM you already run.' },
    ],
    logos: ['York Regional Police', 'States of Jersey Police'],
    story: {
      quote: 'Hypergate is easy to install and configure, and it seamlessly integrates into our existing MobileIron MDM environment',
      by: 'Security Administrator, York Regional Police',
      facts: ['Greatly reduced support due to single sign-on', 'Increased operational security through Kerberos', 'Increased user experience and convenience'],
      href: 'https://hypergate.com/blog/success-story-with-york-regional-police/', link: 'Read the York Regional Police story',
    },
  },
  {
    slug: 'finance', answer: ['Hypergate gives banks Android Enterprise single sign-on to their Windows authentication, including on employee-owned devices.', 'Jefferies, a Fortune 500 bank with 5000 employees, uses Hypergate for single sign-on to in-house systems.', 'At Jefferies, 85 percent of work devices are employee-owned, and staff open internal websites in Chrome on Android.'], icon: 'coins', name: 'Banking and finance', short: 'Finance', shape: 'lock', tone: 'mint',
    title: 'Bankers reach in‑house systems,|<em>on any phone</em>',
    lead: 'Hypergate gives Android Enterprise single sign-on to your Windows authentication, including on employee-owned devices.',
    card: 'Single sign-on to in-house systems, including on BYOD.',
    needs: [
      { title: 'Access on the move', text: 'Senior bankers travel often and still need in-house finance systems away from the office.' },
      { title: 'Security standards', text: 'Banks keep rigorous security standards, and identity stays on premise.' },
    ],
    points: [
      { icon: 'phone', title: 'Bring your own device', text: 'Works in the Android work profile, so personal phones get secure single sign-on.' },
      { icon: 'key', title: 'On-premise single sign-on', text: 'Legacy and web apps sign in through your existing Windows authentication.' },
      { icon: 'forest', title: 'Complex directories', text: 'Multiple forests are supported, like your domain-joined Windows clients.' },
    ],
    logos: ['Jefferies'],
    story: {
      facts: ['Investment bank with 5000 employees', '85 percent of work devices are employee-owned', 'Single sign-on to in-house systems with Hypergate'],
      href: 'https://hypergate.com/blog/success-story-jefferies/', link: 'Read the Jefferies story',
    },
  },
  {
    slug: 'insurance', answer: ['Hypergate gives insurers single sign-on and file access on managed phones, on their own infrastructure.', 'Employees open intranet sites, business apps and file shares without typing a password on the phone.', 'Sign-in stays with your Active Directory and files stay on your file servers, with no cloud copy.'], icon: 'umbrella', name: 'Insurance', short: 'Insurance', shape: 'check', tone: 'mint',
    title: 'Secure mobile access|<em>for insurers</em>',
    lead: 'Insurers put privacy and security first. Hypergate keeps sign-in and files on your own infrastructure.',
    card: 'Sign-in and file access that stay on your own infrastructure.',
    needs: [
      { title: 'Privacy first', text: 'Identity and files stay on your own servers, while staff still work from the phone.' },
      { title: 'Less friction', text: 'Staff expect a mobile-first workflow with minimal friction, wherever they work.' },
    ],
    points: [
      { icon: 'key', title: 'Single sign-on', text: 'Intranet and business apps open without a password prompt.' },
      { icon: 'folder', title: 'Files without the cloud', text: 'Open and edit on-premise files in Word or Excel on the phone.' },
      { icon: 'reset', title: 'Self-service passwords', text: 'Users manage their own Active Directory password on the phone.' },
    ],
    logos: ['Suva'],
  },
];
