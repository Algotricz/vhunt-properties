import { defineCollection, z } from 'astro:content';
import { glob } from 'astro/loaders';

const blog = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/blog' }),
  schema: z.object({
    title: z.string(),
    description: z.string(),
    pubDate: z.coerce.date(),
    updatedDate: z.coerce.date().optional(),
    category: z.string().default('Buyer guide'),
    readMinutes: z.number().default(4),
    draft: z.boolean().default(false),
    legalReview: z.boolean().default(false), // set true once reviewed by an advocate (spec §17)
  }),
});

export const collections = { blog };
