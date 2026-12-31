<?php
/** Static page copy reused by the landing-page sections in login.php. */

function about_body(): string
{
    return <<<'HTML'
<p>Welcome to the Rams Internship Assessment System (RIAS) of Asia Pacific College (APC)!</p>
<p>Our platform is designed to bridge the gap between academic learning and industry practice, providing students, faculty, and companies with an efficient, streamlined, and reliable system for managing internships and their assessments.</p>
<p>Our mission is to empower students with hands-on experience in their chosen fields, ensure effective coordination between stakeholders, and maintain a high standard of internship assessment. Through RIAS, we aim to foster growth, skill development, and professional readiness for APC students.</p>
<p>The Internship Assessment System is a digital platform that simplifies and enhances the entire internship process by offering:</p>
<ul>
  <li>Streamlined Application Process: Students can easily apply for internships and track their progress.</li>
  <li>Real-Time Monitoring: Supervisors and mentors can monitor student performance and provide feedback.</li>
  <li>Comprehensive Assessment: Evaluations are conducted based on pre-defined criteria, ensuring fairness and consistency.</li>
  <li>Industry Collaboration: We collaborate with top-tier companies to provide diverse and meaningful internship opportunities.</li>
  <li>User-Friendly Interface: Designed with simplicity and accessibility in mind, the platform ensures a seamless experience for all users.</li>
  <li>Transparency: From application to assessment, every step is clear and trackable.</li>
</ul>
<p><strong>Who We Serve:</strong></p>
<ul>
  <li><strong>Students:</strong> Enabling them to connect classroom knowledge with real-world applications.</li>
  <li><strong>Faculty:</strong> Assisting in managing and assessing student internships with ease.</li>
  <li><strong>Industry Partners:</strong> Providing access to a pool of talented, motivated individuals ready to contribute.</li>
</ul>
<p>Together, let's build a future where academic excellence meets professional competence through the Internship Assessment System of APC!</p>
HTML;
}

function faq_body(): string
{
    return <<<'HTML'
<p><strong>What is the Internship Assessment System?</strong></p>
<p>The Internship Assessment System is a platform designed to help companies and educational institutions track, manage, and evaluate intern performance, replacing manual assessments and scattered spreadsheets.</p>
<p><strong>Where do I register?</strong></p>
<p>There isn't a registration feature for this system. All accounts are created only by the Internship Officer to ensure that only verified email addresses are allowed to access certain features.</p>
<p><strong>It's my first time here. How can I get my password?</strong></p>
<p>An email containing a link is sent to newly created accounts for users to create their password. You can also use "Receive an OTP (One-time Password)" on the sign-in window to get a one-time code by email, or "Forgot Password?" to get a new password link.</p>
HTML;
}