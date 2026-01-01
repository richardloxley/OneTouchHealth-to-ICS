# OneTouchHealth to ICS

<www.onetouchhealth.net> provide software for care agencies to manage their clients.

They provide a web app for family members to view information about the client's care, including a web calendar for upcoming scheduled visits.

I thought it would be useful to be able to subscribe to this calendar, so I could view it in my iCalendar-complatible calendars on my phone, tablet and computer, without having to visit and navigate their website.

This PHP code can be run on your webserver.

You should copy `private/config.example.inc.php` to `private/config.inc.php`, and enter the username and password you use to log into the One Touch Health family website.

You can also customise the URL of the web calendar, if it differs from the one provided.

Then you can take the URL of the directory where you have hosted the code, and use that as the iCalendar (ICS) subscription URL in your calendar software.
