<?php
$pageTitle = 'About Noel and Local Legends Orlando';
$metaDescription = 'Meet Noel Bass, the founder of Local Legends Orlando, and learn why he created a publication dedicated to sharing the stories behind Central Florida businesses and community builders.';
require '../includes/header.php';
?>
<section class="page-intro about-intro">
    <p class="eyebrow">Meet the person behind Local Legends</p>
    <h1>Hi, I’m Noel. I started Local Legends Orlando to tell the stories behind the businesses that make Central Florida feel like home.</h1>
    <p>Behind every storefront, service, nonprofit, and new idea is a person who took a chance on building something. Local Legends Orlando exists to help more people discover those stories.</p>
</section>

<?php /*
Future founder video: insert the responsive embed inside this container, then remove
these PHP comment markers. Keep the video title descriptive for accessibility.
<section class="about-video section" aria-labelledby="founder-video-title">
    <h2 id="founder-video-title" class="visually-hidden">A message from Noel Bass</h2>
    <div class="about-video__embed">
        <iframe src="VIDEO_URL" title="A message from Noel Bass" allowfullscreen></iframe>
    </div>
</section>
*/ ?>

<article class="prose section about-story">
    <section aria-labelledby="why-i-started">
        <h2 id="why-i-started">Why I started Local Legends Orlando</h2>
        <p>Most people only see the finished version of a business. They see the logo, the storefront, the work truck, the website, or the social media page.</p>
        <p>What they do not always see is what happened before that.</p>
        <p>They do not see the late nights, the risks, the unexpected setbacks, the first customer, or the moment someone decided to turn an idea into something real.</p>
        <p>I started Local Legends Orlando because I wanted to learn those stories and give local business owners, entrepreneurs, organizations, and community builders a place to share them.</p>
        <p>Every business has a story worth preserving.</p>
    </section>
    <section aria-labelledby="more-than-publication">
        <h2 id="more-than-publication">More than another local publication</h2>
        <p>My goal is not simply to build another directory or local magazine.</p>
        <p>I want Local Legends Orlando to become a place where people can discover not only what a business does, but who built it, why they started, what they have overcome, and what they hope to do next.</p>
        <p>For now, that begins with written features and practical resources for local businesses. Over time, I plan to expand Local Legends into podcast conversations and video interviews so these stories can be heard and seen in the business owners’ own words.</p>
        <p>I hope it eventually becomes an archive of the people building Central Florida one business, organization, and idea at a time.</p>
    </section>
    <section aria-labelledby="my-background">
        <h2 id="my-background">A little about my background</h2>
        <p>I am also the owner of <a href="https://bastiontech.org/" target="_blank" rel="noopener noreferrer">BastionTech</a>, where I build custom websites and help businesses improve their SEO, online visibility, and digital systems.</p>
        <p>That work has shown me something important: some of the best businesses are not always the easiest ones to find.</p>
        <p>A company may provide outstanding service, care deeply about its customers, and have an incredible story, but still struggle with an outdated website, weak search visibility, or limited marketing resources.</p>
        <p>Local Legends Orlando is one way I can help close that gap by giving good local businesses another place to be discovered.</p>
    </section>
    <section aria-labelledby="story-first">
        <h2 id="story-first">The story always comes first</h2>
        <p>Local Legends Orlando is not built around a hidden sales pitch.</p>
        <p>The purpose of each feature is to listen, document the story, and introduce more people to the person or team behind the business.</p>
        <p>If I notice an opportunity to help someone improve their website, SEO, or online presence, that may become a separate conversation afterward. There is no obligation, and it does not determine whether a story deserves to be featured.</p>
        <p>The story always comes first.</p>
    </section>
    <section aria-labelledby="where-this-goes">
        <h2 id="where-this-goes">Where I hope this goes</h2>
        <p>Five years from now, I would love for Local Legends Orlando to have documented hundreds of local stories, recorded meaningful podcast conversations, produced video interviews, and become a trusted place to discover the people doing good work throughout Central Florida.</p>
        <p>I want business owners to feel seen. I want neighbors to find businesses worth supporting. I want future entrepreneurs to hear honest stories from people who have already taken the leap.</p>
        <p>Most of all, I want Local Legends Orlando to feel personal, useful, and genuinely connected to the community it represents.</p>
    </section>
</article>

<section class="about-cta section" aria-labelledby="share-story-heading">
    <div class="about-cta__inner">
        <h2 id="share-story-heading">Are you building something worth sharing?</h2>
        <p>Whether it is your own business, an organization you care about, or a friend whose work deserves more attention, I would love to hear the story.</p>
        <div class="about-cta__actions">
            <a class="button" href="<?= url('get-featured/') ?>">Share a story <span>→</span></a>
            <a class="text-link" href="<?= url('contact/') ?>">Have a question? Say hello. <span>→</span></a>
        </div>
    </div>
</section>
<?php require '../includes/footer.php'; ?>
