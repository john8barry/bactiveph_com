const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');
const { execFileSync } = require('node:child_process');

const projectRoot = path.resolve(__dirname, '..');
const scriptPath = path.join(
    projectRoot,
    'wordpress/wp-content/themes/blocksy-child/assets/js/size-guide.js'
);
const functionsPath = path.join(
    projectRoot,
    'wordpress/wp-content/themes/blocksy-child/functions.php'
);
const scriptSource = fs.readFileSync(scriptPath, 'utf8');

// Independent expectations from the owner's selected original images.
// Product slugs are explicit: display names and chart IDs are not URL identities.
const guides = [
    {
        chart: 'court-skort', slugs: ['the-court-skort'], name: 'Court Skort',
        sha256: '341ebb2b36beefa5ac339db20f64cbf87925b06b419ddaa63a35c4ccf7f4f4dc',
        values: [
            'Sizes, in order: 4, 6, 8, 10, 12, 14.',
            'Length: 35, 36, 37, 38, 39, 40.', 'Waist: 64, 68, 72, 76, 80, 84.',
            'Inner Hip: 72, 76, 80, 84, 88, 92.',
            'Inner Leg Opening: 40, 42, 44, 46, 48, 50.',
            'Inner Length: 8.5, 8.8, 9.1, 9.4, 9.7, 10.0.',
        ],
        instructions: [
            'Measure from the top of the waistband to the hem.',
            'Measure around the narrowest part of your waist.',
            'Measure around the fullest part of your hips (below the waistband).',
            'Measure across the leg opening of the built-in shorts.',
            'Measure the length of the inner shorts (from crotch to hem).',
            'Please allow 1–2 cm difference due to manual measurement.',
        ],
    },
    {
        chart: 'strappy-bra', slugs: ['the-strappy-bra'], name: 'Strappy Bra',
        sha256: 'db7ad53c2283b43d720c2275b29faab279f8e6d6dbf7be99d34633bcf95cf324',
        values: [
            'Each size lists Upper Bust, Under Bust and Waist, in that order.',
            'S: 84, 69, 63.', 'M: 91, 76, 79.', 'L: 93, 81, 84.', 'XL: 103, 89, 95.',
        ],
        instructions: [
            'Upper Bust: Measure around the fullest part of your bust, keeping the tape level.',
            'Under Bust: Measure around the ribcage directly under your bust, keeping the tape level.',
            'Waist: Measure around the narrowest part of your waist.',
            'Scoop neckline, criss cross straps and supportive wide band.',
            'Please allow 1–2 cm difference due to fabric stretch and manufacturing.',
        ],
    },
    {
        chart: 'bubble-dress', slugs: ['bubble-dress'], name: 'Bubble Dress',
        sha256: '3ff8944b83406662e4f94fef60529f37172acaf26c277cea68f4ac717b585785',
        values: [
            'Each size lists Coat Length, Bust, Waist, Hip and Slack Bottom, in that order.',
            'S: 74, 68, 56, 80, 41.', 'M: 76, 72, 60, 84, 43.',
            'L: 78, 76, 64, 88, 45.', 'XL: 80, 80, 68, 92, 47.',
            'XXL: 84, 84, 72, 98, 49.',
        ],
        instructions: [
            'Coat Length: Total length from top of shoulder to bottom hem of outer skirt.',
            'Bust: Measure around the fullest part of your bust.',
            'Waist: Measure around the narrowest part of your waist.',
            'Hip: Measure around the fullest part of your hips.',
            'Slack Bottom: This is the flat half-width of the leg opening of the built-in inner shorts.',
            'Double to get full thigh opening circumference.',
            'This dimension tells how loose/tight the inner shorts fit around your thighs.',
            'Please allow 1–2 cm difference due to manual measurement.',
        ],
    },
    {
        chart: 'match-dress', slugs: ['the-match-dress'], name: 'Match Dress',
        sha256: 'ba42bf1d802427f80e10bc4bd24c231511f1fcfebffe6e3834292a78cca2af62',
        values: [
            'Each size lists Coat Length, Bust, Waist and Hip, in that order.',
            'S: 77, 74, 60, 84.', 'M: 79, 78, 64, 88.',
            'L: 81, 82, 68, 92.', 'XL: 83, 86, 72, 96.',
        ],
        instructions: [
            'Bust: Measure around the fullest part of your bust, keeping the tape level.',
            'Waist: Measure around the narrowest part of your waist.',
            'Hip: Measure around the fullest part of your hips.',
            'Coat Length: Total length from top of shoulder to bottom hem of outer skirt.',
            'Clean front design, back cutout detail and signature waist band.',
            'Please allow 1–2 cm difference due to fabric stretch and manufacturing.',
        ],
    },
    {
        chart: 'serve-dress', slugs: ['the-serve-dress'], name: 'Serve Dress',
        sha256: '780f5994fe93e494080d10020c8225d14d0ee027288a04ff19c7c634dbd7c7f9',
        values: [
            'Sizes, in order: 4, 6, 8, 10, 12.',
            'Length: 71, 73, 75, 77, 79.', 'Bust: 72, 76, 80, 84, 88.',
            'Hem Circumference: 70, 74, 78, 82, 86.',
        ],
        instructions: [
            'Bust: Measure around the fullest part of your bust, keeping the tape level.',
            'Length: Measure from the top of the shoulder to the hem.',
            'Hem Circumference: Measure around the bottom hem opening of the dress.',
            'Please allow 1–2 cm difference due to manual measurement.',
        ],
    },
    {
        chart: 'elite-dress', slugs: ['the-eyelet-dress'], name: 'Elite Dress',
        sha256: '2fd6f034828fb829936a3efd8f4dac1d64b304f7905032a2cd0b90e1db0cb897',
        values: [
            'Each size lists Bust, Waist, Hip, Coat Length and Slack Bottom, in that order.',
            'S: 78–84, 62–68, 86–92, 78, 24.', 'M: 84–90, 68–74, 92–98, 79, 25.',
            'L: 90–96, 74–80, 98–104, 80, 26.', 'XL: 96–102, 80–86, 104–110, 81, 27.',
        ],
        instructions: [
            'Bust: Measure around the fullest part of your bust, keeping the tape level.',
            'Waist: Measure around the narrowest part of your waist.',
            'Hip: Measure around the fullest part of your hips.',
            'Coat Length: Total length from top of shoulder to bottom hem of outer skirt.',
            'Slack Bottom: This is the flat half-width of the leg opening of the built-in inner shorts.',
            'Double to get full thigh opening circumference.',
            'This dimension tells how loose/tight the inner shorts fit around your thighs.',
            'Measurements may vary slightly (±1–2 cm) due to fabric stretch and manufacturing.',
        ],
    },
    {
        chart: 'courtline-dress', slugs: ['the-ace-dress'], name: 'Courtline Dress',
        sha256: '9d24a369872e87363460888bc4e367933c0555a222740d75bad2cd95cafcc73d',
        values: [
            'Each size lists Waist, Hip, Pants Length and Thigh, in that order.',
            'S: 63, 90, 86, 70.5.', 'M: 67, 94, 88, 72.5.',
            'L: 71, 98, 90, 74.5.', 'XL: 75, 102, 92, 76.5.',
        ],
        instructions: [
            'Bust: Measure around the fullest part of your bust, keeping the tape level.',
            'Waist: Measure around the narrowest part of your waist.',
            'Hip: Measure around the fullest part of your hips.',
            'Pants Length: Total length from top of shoulder to bottom hem of outer skirt.',
            'Thigh: Measure around the fullest part of your thigh.',
            'Clean front design, back cutout detail and signature waist band.',
            'Please allow 1–2 cm difference due to fabric stretch and manufacturing.',
        ],
    },
    {
        chart: 'mens-polo-tee', slugs: ['every-active-polo'],
        name: 'Men’s Polo', filename: 'mens-polo-tee-illustrated-20261002.jpg',
        sha256: 'a873c0e9161028a868126d8189ea179c5435abfe38ead75f80482a4c5cd06d7a',
        values: [
            'Each size lists Bust, Shoulder Width, Sleeve Length and Cuff, in that order.',
            'S: 98, 43, 20.5, 34.', 'M: 102, 44.5, 23, 35.3.',
            'L: 106, 46, 23.5, 36.6.', 'XL: 110, 47.5, 25, 37.9.',
            'XXL: 114, 49, 26.5, 39.2.',
        ],
        instructions: [
            'Shoulder Width: Measure from one shoulder seam to the other.',
            'Bust: Measure around the fullest part of your chest.',
            'Sleeve Length: Measure from the shoulder seam to the end of the sleeve.',
            'Cuff: Measure around the sleeve opening.',
            'Please allow 1–2 cm difference due to manual measurement.',
            'Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
        ],
    },
    {
        chart: 'mens-tee', slugs: ['everyday-active-tee'], name: 'Men’s T-Shirt',
        filename: 'mens-tee-illustrated-20261107.jpg',
        sha256: 'b55ba641e0257961b54e50d331091ddc7cb87769662ab5a62d5b784a0feb5fdd',
        values: [
            'Each size lists Length, Bust, Hem Width and Sleeve Length, in that order.',
            'S: 68, 96, 96, 22.5.', 'M: 70, 102, 102, 23.5.',
            'L: 72, 108, 108, 24.5.', 'XL: 74, 114, 114, 25.5.',
            'XXL: 76, 120, 120, 26.5.',
        ],
        instructions: [
            'Length: Measure from the highest point of the shoulder to the bottom hem.',
            'Bust: Measure around the fullest part of your chest.',
            'Hem Width: Measure around the bottom hem of the shirt.',
            'Sleeve Length: Measure from the shoulder seam to the end of the sleeve.',
            'Please allow 1–2 cm difference due to manual measurement.',
            'Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
        ],
    },
    {
        chart: 'mens-shorts', slugs: ['essential-workout-shorts'], name: 'Essential Workout Shorts',
        filename: 'mens-shorts-illustrated-20261107.jpg',
        sha256: 'ebf7bb09d24ffc4bab2e3a869dbaedfce853a98fef901417986dcccacff224b2',
        values: [
            'Each size lists Length, Waist, Hip and Leg Opening, in that order.',
            'S: 42.5, 72, 100, 61.2.', 'M: 43.5, 76, 104, 63.2.',
            'L: 44.5, 80, 108, 65.2.', 'XL: 45.5, 84, 112, 67.2.', 'XXL: 46.5, 88, 116, 69.2.',
        ],
        instructions: [
            'Waist: Measure around the narrowest part of your waist (usually where you bend side to side).',
            'Hip: Measure around the fullest part of your hips.',
            'Length: Measure from the top of the waistband to the bottom hem.',
            'Leg Opening: Measure across the leg opening (one side, laid flat).',
            'Please allow 1–2 cm difference due to manual measurement.',
            'Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
        ],
    },
    {
        chart: 'go-anywhere-shorts', slugs: ['go-anywhere-performance-shorts'], name: 'Go-Anywhere Performance Shorts',
        filename: 'go-anywhere-shorts-illustrated-20261107.jpg',
        sha256: '00f262b44c137a06db74953d89f4992f10a0b75b23fa629f5041a86fa654966d',
        values: [
            'Each size lists Length, Waist, Hip and Leg Opening, in that order.',
            'S: 46, 72, 100, 58.', 'M: 47, 76, 104, 60.',
            'L: 48, 80, 108, 62.', 'XL: 49, 84, 112, 64.', 'XXL: 50, 88, 116, 66.',
        ],
        instructions: [
            'Waist: Measure around the narrowest part of your waist (usually where you bend side to side).',
            'Hip: Measure around the fullest part of your hips.',
            'Length: Measure from the top of the waistband to the bottom hem.',
            'Leg Opening: Measure across the leg opening (one side, laid flat).',
            'Please allow 1–2 cm difference due to manual measurement.',
            'Lightweight and breathable, moisture wicking, 4-way stretch and comfort for every move.',
        ],
    },
    {
        chart: 'banded-waist-zip-polo', slugs: ['banded-waist-zip-polo'], name: 'Banded Waist Zip Polo',
        filename: 'banded-waist-zip-polo-illustrated-20261107.jpg',
        sha256: 'cf54503a521ad8f1a736810513104b71a45aaf088124961dcdbeefca0fc79c41',
        values: [
            'Each size lists Length, Neck Width and Bust, in that order.',
            'S: 48.5, 18, 88.',
            'M: 50, 18, 92.',
            'L: 51.5, 19, 96.',
            'XL: 53, 19, 102.',
            '2XL: 54.5, 20, 108.',
            '3XL: 56, 20, 114.',
        ],
        instructions: ['Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Neck Width: Measure across the neckline from seam to seam.'],
    },
    {
        chart: 'clubhouse-zip-polo', slugs: ['clubhouse-zip-polo'], name: 'The Clubhouse Zip Polo',
        filename: 'clubhouse-zip-polo-illustrated-20261107.jpg',
        sha256: 'adb1c2d8fa1985633ba2a2c41bbd256a0ba4a122b58ff784628c3e325fd599bc',
        values: [
            'Each size lists Length, Bust, Waist, Sleeve Length and Shoulder Width, in that order.',
            'S: 54, 86, 72, 23.4, 38.',
            'M: 56, 90, 76, 24, 39.',
            'L: 58, 94, 80, 24.6, 40.',
            'XL: 60, 100, 84, 25.2, 41.5.',
            '2XL: 61, 106, 88, 25.8, 43.',
            '3XL: 62, 112, 92, 26.4, 44.5.',
        ],
        instructions: ['Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder Width: Measure across the back from shoulder seam to shoulder seam. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve.'],
    },
    {
        "chart": "clubline-polo",
        "slugs": [
            "the-clubline-polo"
        ],
        "name": "Clubline Polo",
        "filename": "clubline-polo-illustrated-20261116.jpg",
        "sha256": "ce144221d8b39690a7037fee950e87bacd39fdaded74dd9dc957c52713e6026e",
        "values": [
            "Each size lists Length, Shoulder Width, Bust and Waist, in that order.",
            "S: 58, 35, 82, 74.",
            "M: 60, 36, 86, 78.",
            "L: 62, 37, 90, 82.",
            "XL: 64, 38.5, 96, 88.",
            "2XL: 65, 40, 108, 94.",
            "3XL: 66, 41.5, 108, 100."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder Width: Measure across the back from shoulder seam to shoulder seam. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve."
        ]
    },
    {
        "chart": "gym-essential-tank",
        "slugs": [
            "the-gym-essential-tank"
        ],
        "name": "Gym Essential Tank",
        "filename": "gym-essential-tank-illustrated-20261116.jpg",
        "sha256": "5edf3a7fdbae5f67020ce2ccdd6e7cc479546ca341256b80f9506623a8ab6464",
        "values": [
            "Each size lists Length, Bust and Hem, in that order.",
            "S/6: 56.5, 81, 86.",
            "M/8: 58, 85, 90.",
            "L/10: 59.5, 89, 94.",
            "XL/12: 61, 93, 98."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Hem: Measure around the bottom opening of the top."
        ]
    },
    {
        "chart": "coreflex-sports-bra",
        "slugs": [
            "the-coreflex-sports-bra"
        ],
        "name": "CoreFlex Sports Bra",
        "filename": "coreflex-sports-bra-illustrated-20261116.jpg",
        "sha256": "77310f89c36535565ff14b75ebd16e95b6bbd0c89ad957574b9c0456ad2b4a89",
        "values": [
            "Each size lists Length, Bust and Hem Circumference, in that order.",
            "4: 34.5, 71, 61.",
            "6: 35.5, 75, 65.",
            "8: 36.5, 79, 69.",
            "10: 37.5, 83, 73.",
            "12: 38.5, 87, 77."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Hem: Measure around the bottom opening of the top. Length: Measure from the highest point of the shoulder down to the hem."
        ]
    },
    {
        "chart": "warm-up-jacket",
        "slugs": [
            "the-warm-up-jacket"
        ],
        "name": "Warm-Up Jacket",
        "filename": "warm-up-jacket-illustrated-20261116.jpg",
        "sha256": "8c796bd5a59673eb7b4eb1609939ac6e7edf3ab8d6cf1be21afa9c0521b49db6",
        "values": [
            "Each size lists Bust, Length, Shoulder and Sleeve Length, in that order.",
            "S: 37, 54.5, 32.5, 61.",
            "M: 39, 56, 34.5, 62.",
            "L: 41, 57.5, 36.5, 63.",
            "XL: 43, 59, 38.5, 64."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder: Measure across the widest part of the shoulders. Sleeve Length: Measure from the shoulder seam down to the end of the sleeve."
        ]
    },
    {
        "chart": "all-size-pleated-skort",
        "slugs": [
            "all-size-pleated-skort"
        ],
        "name": "All-Size Pleated Skort",
        "filename": "all-size-pleated-skort-illustrated-20261116.jpg",
        "sha256": "332166447c6b29105aeb86a065a9ee707d58b9fe0efde5de29f1c6c57022a741",
        "values": [
            "Each size lists Length, Waist, Inner Hip, Inner Leg Opening and Inner Length, in that order.",
            "L: 37, 72, 80, 44, 9.1.",
            "XL: 38, 76, 84, 46, 9.4.",
            "2XL: 39, 80, 88, 48, 9.7.",
            "3XL: 40, 84, 92, 50, 10.0."
        ],
        "instructions": [
            "Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Inner Hip: Measure around the fullest part of your hips (below the waistband). Inner Leg Opening: Measure across the leg opening of the built-in shorts. Inner Length: Measure the length of the inner shorts (from crotch to hem)."
        ]
    },
    {
        "chart": "match-polo",
        "slugs": [
            "the-match-polo"
        ],
        "name": "Match Polo",
        "filename": "match-polo-illustrated-20261116.jpg",
        "sha256": "26602e97ddfd489036e29f0be16d4d5da8847b8093be92b36a8fa56c76209c0b",
        "values": [
            "Each size lists Bust, Shoulder and Length, in that order.",
            "S: 82, 36, 48.",
            "M: 86, 37.5, 49.5.",
            "L: 90, 39, 51.",
            "XL: 94, 40.5, 52.5."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Shoulder: Measure across the back from shoulder seam to shoulder seam. Length: Measure from the highest point of the shoulder down to the hem."
        ]
    },
    {
        "chart": "everyday-tee",
        "slugs": [
            "the-everyday-tee"
        ],
        "name": "Everyday Tee",
        "filename": "everyday-tee-illustrated-20261116.jpg",
        "sha256": "5dd4ce3ad2300f43b769a3eadaa04dc86a168bbdd430daa6fe9b722ad33437ae",
        "values": [
            "Each size lists Length, Bust and Shoulder, in that order.",
            "S: 55, 74, 32.5.",
            "M: 56, 78, 33.7.",
            "L: 57, 82, 34.9.",
            "XL: 58, 86, 36.1."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level. Length: Measure from the highest point of the shoulder down to the hem. Shoulder: Measure across the back from shoulder seam to shoulder seam."
        ]
    },
    {
        "chart": "swing-skort",
        "slugs": [
            "the-swing-skort"
        ],
        "name": "Swing Skort",
        "filename": "swing-skort-illustrated-20261116.jpg",
        "sha256": "0ad39345bc63889c2917c720b8243678cb5fb0d6d1ff16a07d757a1307044712",
        "values": [
            "Each size lists Length, Waist, Inner Hip, Inner Leg Opening and Inner Length, in that order.",
            "S: 35, 64, 72, 40, 8.5.",
            "M: 36, 68, 76, 42, 8.8.",
            "L: 37, 72, 80, 44, 9.1.",
            "XL: 38, 76, 84, 46, 9.4.",
            "2XL: 39, 80, 88, 48, 9.7."
        ],
        "instructions": [
            "Length: Measure from the top of the waistband to the hem. Waist: Measure around the narrowest part of your waist. Inner Hip: Measure around the fullest part of your hips (below the waistband). Inner Leg Opening: Measure across the leg opening of the built-in shorts. Inner Length: Measure the length of the inner shorts (from crotch to hem)."
        ]
    },
    {
        "chart": "flow-skort",
        "slugs": [
            "the-flow-skort"
        ],
        "name": "Flow Skort",
        "filename": "flow-skort-illustrated-20261203.jpg",
        "sha256": "01824f26c510a83b860769c4e488dad1412e6cc53d3a47cfe93309fff7bf56cc",
        "values": [
            "Each size lists Length, Waist and Hip, in that order.",
            "S: 33, 62, 72.",
            "M: 34, 66, 78.",
            "L: 35, 70, 84.",
            "XL: 36, 74, 90."
        ],
        "instructions": [
            "Length: Measure from the top of the waistband to the hem.",
            "Waist: Measure around the narrowest part of your waist.",
            "Hip: Measure around the fullest part of your hips.",
            "Please allow 1–2 cm difference due to manual measurement."
        ],
        "units": "centimeters (cm)"
    },
    {
        "chart": "mesh-flow-skort",
        "slugs": [
            "the-mesh-flow-skort"
        ],
        "name": "Mesh Flow Skort",
        "filename": "mesh-flow-skort-illustrated-20261203.jpg",
        "sha256": "9cffab70317a5aa055c5bad05596787b7b637cbb2e3c1dbd343f6cc5a5e72499",
        "values": [
            "Each size lists Waist, Hip and Length, in that order.",
            "S: 63, 73, 30.5.",
            "M: 68, 78, 31.5.",
            "L: 73, 83, 32.5.",
            "XL: 78, 88, 33.5."
        ],
        "instructions": [
            "Waist: Measure around the narrowest part of your waist.",
            "Hip: Measure around the fullest part of your hips.",
            "Length: Measure from the top of the waistband to the hem.",
            "Please allow 1–2 cm difference due to manual measurement."
        ],
        "units": "centimeters (cm)"
    },
    {
        "chart": "mesh-overlay-biker-skort",
        "slugs": [
            "the-mesh-overlay-biker-skort"
        ],
        "name": "Mesh Overlay Biker Skort",
        "filename": "mesh-overlay-biker-skort-illustrated-20261203.jpg",
        "sha256": "f83c1bedce62a42a82ff344348cb19fda05e80de2ccf3b8349e5ef24954c6c1e",
        "values": [
            "Each size lists Waist, Length and Hip, in that order.",
            "S: 56, 29, 66.",
            "M: 60, 30, 70.",
            "L: 64, 31, 74.",
            "XL: 68, 32, 78."
        ],
        "instructions": [
            "Waist: Measure around the narrowest part of your waist.",
            "Length: Measure from the top of the waistband to the hem.",
            "Hip: Measure around the fullest part of your hips.",
            "Please allow 1–2 cm difference due to manual measurement."
        ],
        "units": "centimeters (cm)"
    },
    {
        "chart": "cross-back-bra",
        "slugs": [
            "the-cross-back-bra"
        ],
        "name": "Cross-back Bra",
        "filename": "cross-back-bra-illustrated-20261203.jpg",
        "sha256": "3d6075ff8af5287689cc190e69e9968ca7ace52b5f5816fb6a53d13a8fea8724",
        "values": [
            "Each size lists Length, Bust and Under Bust, in that order.",
            "S: 27, 34.5, 31.5.",
            "M: 28, 36.5, 33.5.",
            "L: 29, 38.5, 35.5.",
            "XL: 30, 40.5, 36.5."
        ],
        "instructions": [
            "Bust: Measure around the fullest part of your bust, keeping the tape level.",
            "Under Bust: Measure around the bottom opening of the bra.",
            "Length: Measure from the highest point of the shoulder down to the hem.",
            "Please allow 1–2 cm difference due to fabric stretch and manufacturing."
        ],
        "units": "inches (in)"
    },
].map(guide => ({ ...guide, filename: guide.filename ?? `${guide.chart}-illustrated-20260919.jpg` }));
const productGuides = guides.flatMap(guide => guide.slugs.map(slug => ({ ...guide, slug })));

function loadSizeGuide(options = {}) {
    const documentListeners = {};
    const modalListeners = {};
    const triggerListeners = {};
    const closeListeners = {};

    const trigger = {
        focusCount: 0,
        addEventListener(type, handler) {
            triggerListeners[type] = handler;
        },
        focus() {
            this.focusCount += 1;
        },
    };

    const closeButton = {
        addEventListener(type, handler) {
            closeListeners[type] = handler;
        },
    };

    const modal = {
        open: false,
        showCount: 0,
        closeCount: 0,
        querySelector(selector) {
            return selector === '.bactive-modal-close' ? closeButton : null;
        },
        addEventListener(type, handler) {
            modalListeners[type] = handler;
        },
        showModal() {
            this.open = true;
            this.showCount += 1;
        },
        close() {
            this.open = false;
            this.closeCount += 1;
            modalListeners.close?.();
        },
    };

    if (options.unsupportedDialog) {
        modal.showModal = undefined;
    }

    const document = {
        addEventListener(type, handler) {
            documentListeners[type] = handler;
        },
        getElementById(id) {
            if (options.missingModal) {
                return null;
            }

            return id === 'bactive-size-modal' ? modal : null;
        },
        querySelectorAll(selector) {
            return selector === '.bactive-size-guide-link' ? [trigger] : [];
        },
    };

    vm.runInNewContext(scriptSource, { document });
    documentListeners.DOMContentLoaded();

    return { closeButton, closeListeners, modal, modalListeners, trigger, triggerListeners };
}

test('pages without a product dialog initialize without side effects', () => {
    const fixture = loadSizeGuide({ missingModal: true });

    assert.deepEqual(fixture.triggerListeners, {});
    assert.deepEqual(fixture.modalListeners, {});
});

test('product trigger opens the native dialog without navigating', () => {
    const fixture = loadSizeGuide();
    let prevented = false;

    fixture.triggerListeners.click({
        preventDefault() {
            prevented = true;
        },
    });

    assert.equal(prevented, true);
    assert.equal(fixture.modal.open, true);
    assert.equal(fixture.modal.showCount, 1);
});

test('close button closes the dialog and returns focus to its trigger', () => {
    const fixture = loadSizeGuide();

    fixture.triggerListeners.click({ preventDefault() {} });
    fixture.closeListeners.click();

    assert.equal(fixture.modal.open, false);
    assert.equal(fixture.modal.closeCount, 1);
    assert.equal(fixture.trigger.focusCount, 1);
});

test('backdrop click closes, while clicks inside the dialog do not', () => {
    const fixture = loadSizeGuide();

    fixture.triggerListeners.click({ preventDefault() {} });
    fixture.modalListeners.click({ target: {} });
    assert.equal(fixture.modal.closeCount, 0);

    fixture.modalListeners.click({ target: fixture.modal });
    assert.equal(fixture.modal.closeCount, 1);
});

test('native close events return focus to the trigger', () => {
    const fixture = loadSizeGuide();

    fixture.triggerListeners.click({ preventDefault() {} });
    fixture.modal.close();

    assert.equal(fixture.trigger.focusCount, 1);
});

test('the same trigger can reopen the dialog after it closes', () => {
    const fixture = loadSizeGuide();

    fixture.triggerListeners.click({ preventDefault() {} });
    fixture.modal.close();
    fixture.triggerListeners.click({ preventDefault() {} });

    assert.equal(fixture.modal.open, true);
    assert.equal(fixture.modal.showCount, 2);
});

test('unsupported dialogs retain the Size Guide page fallback', () => {
    const fixture = loadSizeGuide({ unsupportedDialog: true });
    let prevented = false;

    fixture.triggerListeners.click({
        preventDefault() {
            prevented = true;
        },
    });

    assert.equal(prevented, false);
});

test('PHP markup exposes an accessible dialog and usable fallback link', () => {
    const markup = fs.readFileSync(functionsPath, 'utf8');

    assert.match(markup, /home_url\( '\/size-guide\/' \)/);
    assert.match(markup, /'bactive-size-guide'/);
    assert.match(markup, /\/assets\/js\/size-guide\.js/);
    assert.match(markup, /\/assets\/css\/size-guide\.css/);
    assert.match(markup, /aria-haspopup="dialog"/);
    assert.match(markup, /aria-controls="bactive-size-modal"/);
    assert.match(markup, /aria-labelledby="bactive-size-modal-title"/);
    assert.match(markup, /aria-describedby=/);
    assert.match(markup, /add_filter\( 'the_content', 'bactive_size_guide_page_content' \)/);
    assert.match(markup, /is_page\( 'size-guide' \)/);
    assert.doesNotMatch(markup, /you\\'re/);
});

// Execute the actual isolated size-guide section with a minimal WordPress
// contract. This tests rendered exact-product routing, not just source patterns.
function renderGuide({ slug = '', product = true, page = false, admin = false,
    loop = true, main = true, action = 'modal', chart = '', query = {} } = {}) {
    const source = fs.readFileSync(functionsPath, 'utf8');
    const start = source.indexOf('add_action( \'woocommerce_single_product_summary\', \'bactive_size_guide_link\'');
    const end = source.indexOf('/**\n * Phase 4: Sticky Add-to-Cart HTML', start);
    assert.ok(start > 0 && end > start, 'size-guide section exists');
    const config = Buffer.from(JSON.stringify({ slug, product, page, admin, loop, main, action, chart, query })).toString('base64');
    const section = Buffer.from(source.slice(start, end)).toString('base64');
    const php = `
        $config = json_decode(base64_decode('${config}'), true);
        $_GET = $config['query'];
        function add_action(...$args) {}
        function add_filter(...$args) {}
        function is_product() { return $GLOBALS['config']['product']; }
        function get_queried_object_id() { return 123; }
        function get_post_field($field, $id) {
            if ($field !== 'post_name' || $id !== 123) {
                throw new Exception('Unexpected product identity lookup');
            }
            return $GLOBALS['config']['slug'];
        }
        function is_page($slug) { return $slug === 'size-guide' && $GLOBALS['config']['page']; }
        function is_admin() { return $GLOBALS['config']['admin']; }
        function in_the_loop() { return $GLOBALS['config']['loop']; }
        function is_main_query() { return $GLOBALS['config']['main']; }
        function home_url($path) { return 'https://bactiveph.com' . $path; }
        function get_stylesheet_directory_uri() { return 'https://bactiveph.com/wp-content/themes/blocksy-child'; }
        function esc_url($value) { return htmlspecialchars($value, ENT_QUOTES); }
        function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES); }
        function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES); }
        eval(base64_decode('${section}'));
        switch ($config['action']) {
            case 'modal': bactive_size_guide_modal(); break;
            case 'link': bactive_size_guide_link(); break;
            case 'page': echo bactive_size_guide_page_content('original content'); break;
            case 'content': echo bactive_get_size_guide_content('test-title', $config['chart']); break;
            default: throw new Exception('Unexpected test action');
        }
    `;
    return execFileSync('php', ['-r', php], { encoding: 'utf8' });
}

for (const { slug, ...guide } of productGuides) {
    test(`${slug} displays its original chart and complete nonvisual measurements`, () => {
        const html = renderGuide({ slug });
        assert.equal([...html.matchAll(/<img /g)].length, 1);
        assert.doesNotMatch(html, /<table|<dl|<h3/);
        assert.ok(html.includes(guide.name + ' size chart'));
        assert.ok(html.includes('/assets/images/size-guides/' + guide.filename));
        const descriptionId = guide.chart + '-measurements-description';
        assert.ok(html.includes(`aria-describedby="${descriptionId}"`));
        const description = html.match(new RegExp(`<div id="${descriptionId}" hidden>([^<]+)</div>`))?.[1];
        assert.ok(description, 'link references a hidden complete text alternative');
        assert.ok(description.includes('measurements in ' + (guide.units ?? 'centimeters (cm)') + '.'));
        for (const value of [...guide.values, ...guide.instructions]) {
            assert.ok(description.includes(value), `${guide.chart}: ${value}`);
        }
        assert.ok(description.includes('If you are between sizes, we recommend sizing up for a more comfortable fit.'));
        for (const other of guides.filter(item => item.chart !== guide.chart)) {
            assert.ok(!html.includes('/size-guides/' + other.filename + '"'), 'another product chart must not appear');
        }
    });
}

test('other skorts, dresses and unknown products never inherit an approved chart', () => {
    for (const slug of ['the-everyday-skort', 'the-flow-skort-lookalike', 'the-breeze-skort',
        'the-court-dress', 'the-ribbed-tank', 'the-sculpt-legging', 'the-sculpt-romper',
        'the-bubble-dress', 'the-elite-dress', 'the-courtline-dress',
        'unrelated-mens-polo', 'mens-training-shorts',
        'everyday-active-polo', 'everyday-active-tee-lookalike', 'every-active-polo-lookalike',
        'essential-workout-shorts-lookalike',
        'the-court-skort-lookalike', 'the-eyelet-dress-lookalike', 'Bubble-Dress', '']) {
        const html = renderGuide({ slug });
        assert.match(html, /Size guidance/);
        assert.match(html, /https:\/\/bactiveph.com\/contact\//);
        assert.doesNotMatch(html, /<table|<img|Skort size chart|80 to 84|Asian fit/);
        assert.match(renderGuide({ slug, action: 'link' }), /\/size-guide\/#sizing-help/);
    }
    for (const chart of ['unapproved', 'skort', ['court-skort'], null, 1]) {
        assert.doesNotMatch(renderGuide({ action: 'content', chart }), /<img|<table/);
    }
    assert.equal(renderGuide({ slug: 'the-court-skort', product: false }), '');
});

test('product charts ignore variation and chart query values', () => {
    for (const { slug } of productGuides) {
        const expected = renderGuide({ slug });
        for (const size of ['S', 'XL', '4', '12']) {
            const html = renderGuide({ slug, query: {
                attribute_pa_size: size, attribute_pa_color: 'black', chart: 'unapproved',
            } });
            assert.equal(html, expected);
        }
    }
    const serve = renderGuide({ slug: 'the-serve-dress' });
    assert.doesNotMatch(serve, /4\s*=\s*S|S:\s*71|XL:\s*79/);
});

test('standalone guide offers a chooser instead of stacking charts', () => {
    const html = renderGuide({ action: 'page', page: true, product: false });
    assert.match(html, /Choose your product/);
    assert.doesNotMatch(html, /<img|<table/);
    assert.equal([...html.matchAll(/<li /g)].length, guides.length);
    for (const { chart, name } of guides) {
        assert.ok(html.includes('/size-guide/?chart=' + chart + '#' + chart + '-size-chart'));
        assert.ok(html.includes('id="' + chart + '-size-chart" class="bactive-size-chart-anchor"'));
        assert.ok(html.includes(name + ' visual size chart'));
    }
    assert.match(html, /id="sizing-help"/);
    for (const override of [{ page: false }, { admin: true }, { loop: false }, { main: false }]) {
        assert.equal(renderGuide({ action: 'page', page: true, ...override }), 'original content');
    }
});

test('product fallback pages show only their exact selected visual chart', () => {
    for (const { chart, slugs, filename } of guides) {
        const html = renderGuide({ action: 'page', page: true, product: false, query: { chart } });
        assert.equal([...html.matchAll(/<img /g)].length, 1);
        assert.doesNotMatch(html, /<table|Choose your product/);
        assert.ok(html.includes(filename));
        assert.ok(html.includes('id="' + chart + '-size-chart" class="bactive-size-chart-anchor"'));
        for (const slug of slugs) {
            const link = renderGuide({ action: 'link', slug });
            assert.ok(link.includes('/size-guide/?chart=' + chart + '#' + chart + '-size-chart'));
        }
        for (const other of guides.filter(item => item.chart !== chart)) {
            assert.ok(!html.includes('/size-guides/' + other.filename + '"'));
        }
    }
});

test('the men’s tee uses its new measurements without changing the existing polo fallback URL', () => {
    const tee = renderGuide({ slug: 'everyday-active-tee' });
    const polo = renderGuide({ slug: 'every-active-polo' });
    assert.ok(tee.includes('S: 68, 96, 96, 22.5.'));
    assert.ok(!tee.includes('S: 98, 43, 20.5, 34.'));
    assert.ok(polo.includes('S: 98, 43, 20.5, 34.'));
    assert.ok(!polo.includes('S: 68, 96, 96, 22.5.'));
    assert.match(renderGuide({ slug: 'everyday-active-tee', action: 'link' }),
        /\/size-guide\/\?chart=mens-tee#mens-tee-size-chart/);
    assert.match(renderGuide({ slug: 'every-active-polo', action: 'link' }),
        /\/size-guide\/\?chart=mens-polo-tee#mens-polo-tee-size-chart/);
});

test('invalid chart queries fail safely to the chooser without reflecting input', () => {
    for (const chart of ['', 'skort', 'court-skort-lookalike', 'Court-skort',
        '../court-skort', '<script>alert(1)</script>', ['court-skort'],
        { key: 'bubble-dress' }, 'the-eyelet-dress', 'elite-dress ', 'mens-polo-tee ',
        'everyday-active-tee', 'every-active-polo', 'essential-workout-shorts',
        'mens-tee ', '../mens-shorts', ['mens-polo-tee'], '__proto__', null, 1]) {
        const html = renderGuide({ action: 'page', page: true, query: { chart } });
        assert.match(html, /Choose your product/);
        assert.doesNotMatch(html, /<img|<table|<script>|\.\.\//);
    }
});

test('original illustrated guides are intact and restricted to their exact products', () => {
    const { createHash } = require('node:crypto');
    for (const { chart, slugs, sha256, filename } of guides) {
        const asset = fs.readFileSync(path.join(projectRoot,
            'wordpress/wp-content/themes/blocksy-child/assets/images/size-guides', filename));
        assert.equal(createHash('sha256').update(asset).digest('hex'), sha256);
        assert.equal(asset.subarray(0, 3).toString('hex'), 'ffd8ff');
        for (const slug of slugs) {
            const html = renderGuide({ slug });
            assert.equal([...html.matchAll(/<img /g)].length, 1);
            assert.doesNotMatch(html, /<table/);
            assert.ok(html.includes(`/assets/images/size-guides/${filename}`));
            assert.match(html, /width="853" height="1280" loading="lazy" alt="[^"]+"/);
            assert.match(html, /target="_blank" rel="noopener" aria-label="Open [^"]+new tab"/);
            for (const other of guides.filter(item => item.chart !== chart)) {
                assert.ok(!html.includes('/size-guides/' + other.filename + '"'));
            }
        }
    }
    // Superseded originals remain intact for scoped rollback; they are no longer rendered.
    for (const [filename, sha256] of [
        ['court-skort-illustrated-20260911.jpg', '9658c8213afa114480f5563f839fb890a93cb786bc019e374d788b6c0b6cdfaf'],
        ['bubble-dress-illustrated-20260911.jpg', '42a81babe16dea20dbeb5bf6a86cd6c8d05880a4466ebd727c78136badbac2e9'],
        ['mens-polo-tee-illustrated-20260921.jpg', '6abaa6fe70448b00c60110129f6f20a966aa465ffe28572c1fc96e86f84c2c92'],
    ]) {
        const asset = fs.readFileSync(path.join(projectRoot,
            'wordpress/wp-content/themes/blocksy-child/assets/images/size-guides', filename));
        assert.equal(createHash('sha256').update(asset).digest('hex'), sha256);
    }
    assert.equal([...renderGuide({ action: 'page', page: true }).matchAll(/<img /g)].length, 0);
    assert.doesNotMatch(renderGuide({ action: 'content', chart: 'unapproved' }), /<img/);
});

test('Swing Skort explains numeric selectors only on its own guide', () => {
    for (const { chart, slugs } of guides) {
        for (const html of [renderGuide({ slug: slugs[0] }), renderGuide({ action: 'page', page: true, query: { chart } })]) {
            assert.equal(html.includes('This chart uses letter sizes. The size selector uses numbers.'), chart === 'swing-skort');
            if (chart === 'swing-skort') assert.ok(html.includes('Contact us to confirm your size.</a>'));
        }
    }
});

test('Cross-back Bra shows length guidance above the illustration on both views', () => {
    for (const html of [renderGuide({ slug: 'the-cross-back-bra' }),
        renderGuide({ action: 'page', page: true, query: { chart: 'cross-back-bra' } })]) {
        const note = html.indexOf('Please confirm the length with B Active before ordering.');
        assert.ok(note >= 0 && note < html.indexOf('<figure'));
        assert.match(html.slice(note, html.indexOf('<figure')), /href="https:\/\/bactiveph\.com\/contact\/"/);
    }
});
