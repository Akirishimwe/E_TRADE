import { Module } from '@nestjs/common';
import { APP_GUARD } from '@nestjs/core';
import { ApiController } from './api.controller.js';
import { ApiService } from './api.service.js';
import { HealthController } from './health.controller.js';
import { DocsController } from './docs.controller.js';
import { AuthGuard } from './auth/auth.guard.js';
import { PrismaModule } from './prisma/prisma.module.js';

@Module({
  imports: [PrismaModule],
  controllers: [ApiController, HealthController, DocsController],
  providers: [ApiService, { provide: APP_GUARD, useClass: AuthGuard }],
})
export class AppModule {}
