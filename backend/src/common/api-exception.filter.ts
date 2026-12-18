import { ArgumentsHost, Catch, ExceptionFilter, HttpException, HttpStatus } from '@nestjs/common';
import { Prisma } from '../generated/prisma/client.js';

@Catch()
export class ApiExceptionFilter implements ExceptionFilter {
  catch(exception: unknown, host: ArgumentsHost) {
    const response = host.switchToHttp().getResponse();
    let status = HttpStatus.INTERNAL_SERVER_ERROR;
    let code = 'internal_error';
    let message = 'The request could not be completed.';
    let details: unknown = {};

    if (exception instanceof HttpException) {
      status = exception.getStatus();
      const payload = exception.getResponse();
      if (typeof payload === 'string') message = payload;
      else if (payload && typeof payload === 'object') {
        const data = payload as Record<string, unknown>;
        const raw = data.message;
        message = Array.isArray(raw) ? raw.join(' ') : String(raw ?? message);
        details = Array.isArray(raw) ? { fields: raw } : {};
      }
      code = status === 401 ? 'unauthorized' : status === 404 ? 'not_found' : status === 409 ? 'conflict' : status === 422 ? 'validation_error' : 'request_error';
    } else if (exception instanceof Prisma.PrismaClientKnownRequestError) {
      if (exception.code === 'P2002') { status = 409; code = 'duplicate_record'; message = 'A record with one of these unique values already exists.'; }
      else if (exception.code === 'P2003' || exception.code === 'P2014') { status = 409; code = 'record_in_use'; message = 'The record cannot be changed while other records refer to it.'; }
    }

    response.status(status).json({ error: { code, message, details } });
  }
}
