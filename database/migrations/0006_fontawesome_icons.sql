-- NexusForum CMS 0006 - migrate legacy emoji icons to Font Awesome classes

UPDATE reaction_types SET icon = CASE slug
    WHEN 'like' THEN 'fa-solid fa-thumbs-up'
    WHEN 'love' THEN 'fa-solid fa-heart'
    WHEN 'funny' THEN 'fa-solid fa-face-laugh'
    WHEN 'wow' THEN 'fa-solid fa-face-surprise'
    WHEN 'sad' THEN 'fa-solid fa-face-sad-tear'
    WHEN 'angry' THEN 'fa-solid fa-face-angry'
    WHEN 'thanks' THEN 'fa-solid fa-hands-praying'
    WHEN 'useful' THEN 'fa-solid fa-lightbulb'
    ELSE icon
END;

UPDATE badges SET icon = CASE slug
    WHEN 'first-post' THEN 'fa-solid fa-pen-nib'
    WHEN 'first-reaction' THEN 'fa-solid fa-heart'
    WHEN 'ten-topics' THEN 'fa-solid fa-comments'
    WHEN 'hundred-posts' THEN 'fa-solid fa-medal'
    WHEN 'helpful' THEN 'fa-solid fa-bullseye'
    ELSE icon
END;

UPDATE categories SET icon = 'fa-solid fa-comments' WHERE slug = 'general';

UPDATE forums SET icon = CASE slug
    WHEN 'announcements' THEN 'fa-solid fa-bullhorn'
    WHEN 'general-discussion' THEN 'fa-solid fa-comments'
    WHEN 'help-support' THEN 'fa-solid fa-circle-question'
    WHEN 'feedback' THEN 'fa-solid fa-lightbulb'
    ELSE icon
END;
