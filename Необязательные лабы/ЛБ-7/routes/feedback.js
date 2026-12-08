import { Router } from 'express';
import { feedbackController } from '../controllers/feedbackController.js';

export function feedbackRouter(file) {
  const router = Router();
  const controller = feedbackController(file);
  router.post('/feedback', controller.create);
  return { router, list: controller.list };
}
